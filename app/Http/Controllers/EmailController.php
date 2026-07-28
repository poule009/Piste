<?php

namespace App\Http\Controllers;

use App\Enums\TypeInteraction;
use App\Http\Requests\AdresseInterlocuteurRequest;
use App\Models\Contact;
use App\Models\Interlocuteur;
use App\Models\ModeleEmail;
use App\Services\PreparationEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * =====================================================================
 *  L'EMAIL DE SUIVI — PRÉPARÉ ICI, ENVOYÉ AILLEURS (brief Phase 6 §2)
 * =====================================================================
 *
 * Piste n'envoie AUCUN email. Ce contrôleur prépare un destinataire, un sujet et
 * un corps, puis rend un lien `mailto:` : c'est l'application mail du téléphone
 * qui envoie, depuis l'adresse personnelle du commercial, et les réponses des
 * prospects arrivent dans SA boîte.
 *
 * Trois conséquences assumées, qui expliquent tout le reste de ce fichier :
 *   - Piste ne connaît pas le texte réellement parti (l'utilisateur peut encore
 *     le retoucher dans son app mail) ;
 *   - Piste ne sait pas si l'envoi a eu lieu ;
 *   - la trace dans l'historique est donc PRODUITE PAR LE COMMERCIAL, jamais par
 *     le système (voir consigner()). L'application range la trace, l'utilisateur
 *     la produit.
 *
 * Rien n'est écrit dans `emails_envoyes` : cette table reste en sommeil,
 * réservée à l'envoi maison d'une évolution future (§2, §9).
 *
 * L'email n'est PAS un type du sélecteur visite/appel du compte-rendu (§3.1) :
 * c'est un bouton distinct sur la fiche, et l'écran de compte-rendu de la Phase 4
 * n'est pas touché.
 *
 * Isolation, comme partout : le contact est résolu par Contact::visiblePar,
 * l'interlocuteur doit appartenir à CE contact, le modèle à CET utilisateur.
 * Tout identifiant hors périmètre donne un 404.
 */
class EmailController extends Controller
{
    public function __construct(
        private readonly PreparationEmail $preparation,
    ) {}

    /**
     * Première étape : à qui, puis à partir de quoi (§3.5).
     *
     * L'écran se dédouble selon ce qu'on sait déjà :
     *   - aucun interlocuteur du tout   → on emmène en créer un ;
     *   - aucune adresse                → on emmène saisir l'adresse ;
     *   - une seule adresse             → destinataire présélectionné, on
     *                                     propose directement les modèles ;
     *   - plusieurs adresses            → on demande à qui AVANT le modèle.
     *
     * Le bouton n'est jamais muet ni grisé : chaque cas mène quelque part.
     */
    public function choix(Request $request, string $contact): View|RedirectResponse
    {
        $contact = $this->contactVisible($request, $contact);

        $destinataires = $this->destinatairesPossibles($contact);

        if ($destinataires->isEmpty()) {
            return $this->detourVersUneAdresse($contact);
        }

        // Un seul destinataire possible : il est choisi d'office. Sinon, on
        // n'accepte que ce que l'URL propose RÉELLEMENT — un identifiant
        // trafiqué ne présélectionne pas la personne d'une autre pharmacie.
        $choisi = $destinataires->count() === 1
            ? $destinataires->first()
            : $destinataires->firstWhere('id', (int) $request->integer('interlocuteur'));

        return view('emails.choix', [
            'contact' => $contact,
            'destinataires' => $destinataires,
            'destinataire' => $choisi,
            'modeles' => $choisi === null
                ? new Collection
                : ModeleEmail::query()->appartenantA($request->user())->recentsDAbord()->get(),
        ]);
    }

    /**
     * L'écran d'écriture : le modèle est rempli, l'utilisateur relit et ajuste,
     * puis ouvre son app mail.
     *
     * Sans `modele`, c'est « écrire sans modèle » — sujet et corps vides. Le
     * modèle, lui, est résolu SCOPÉ à l'utilisateur : celui d'un collègue donne
     * un 404 (§7).
     */
    public function ecrire(Request $request, string $contact): View|RedirectResponse
    {
        $contact = $this->contactVisible($request, $contact);

        $destinataire = $this->destinataireDuContact($contact, $request->integer('interlocuteur'));

        // On n'écrit pas à quelqu'un qui n'a pas d'adresse : plutôt que 404 sur
        // un geste légitime, on renvoie à l'étape qui manque.
        if ($destinataire === null || blank($destinataire->email)) {
            return $this->detourVersUneAdresse($contact, $destinataire);
        }

        $modele = $this->modeleDeLUtilisateur($request);

        $valeurs = $this->preparation->valeurs($contact, $destinataire, $request->user());

        $sujet = $this->preparation->resoudre($modele?->sujet ?? '', $valeurs);
        $corps = $this->preparation->resoudre($modele?->corps ?? '', $valeurs);

        return view('emails.ecrire', [
            'contact' => $contact,
            'destinataire' => $destinataire,
            'modele' => $modele,
            'sujet' => $sujet,
            'corps' => $corps,

            // Les variables restées sans valeur après résolution (§3.3, §7).
            // Elles sont déjà VISIBLES dans le texte ; cette liste sert à dire
            // où regarder. Ne bloque jamais l'ouverture du mail.
            'trous' => $this->preparation->variablesNonResolues($sujet."\n".$corps),

            // Le lien est construit CÔTÉ SERVEUR — c'est le point de vérité, et
            // ce qui part si rien n'est retouché. L'écran le recalcule ensuite à
            // chaque frappe (voir la vue), sans quoi éditer le texte ne servirait
            // à rien ; les deux encodages suivent la même règle (RFC 3986).
            'mailto' => $this->preparation->mailto($destinataire->email, $sujet, $corps),
        ]);
    }

    /**
     * Consigner l'envoi — À L'INITIATIVE DE L'UTILISATEUR (§3.2).
     *
     * Rien n'est écrit à l'ouverture du `mailto:` : Piste ne sait pas si le mail
     * est parti. C'est au retour, et seulement s'il le demande, qu'une ligne
     * entre dans l'historique. Ne pas consigner ne laisse aucune trace et aucun
     * état incohérent — il n'y a rien à réconcilier, puisqu'il n'y avait rien
     * d'ouvert.
     *
     * La ligne est de type `email`, valeur qui existe dans l'énumération du
     * journal depuis la Phase 2 et qui reste ABSENTE du sélecteur visite/appel
     * du compte-rendu (§3.1). Elle ne porte aucune coordonnée : la table
     * `interactions` n'en a tout simplement pas (Phase 2 §3.5).
     *
     * On enchaîne sur la relance directe de la Phase 5 : « email envoyé, je
     * repasse quand ? » est la suite naturelle du geste, et elle réutilise un
     * écran qui existe déjà.
     */
    public function consigner(Request $request, string $contact): RedirectResponse
    {
        $contact = $this->contactVisible($request, $contact);

        $destinataire = $this->destinataireDuContact($contact, $request->integer('interlocuteur'));

        // Aucune saisie libre : la note est GÉNÉRÉE (§6). L'utilisateur n'a rien
        // à rédiger, il confirme un fait.
        $interaction = $contact->interactions()->make([
            'interlocuteur_id' => $destinataire?->id,
            'type' => TypeInteraction::Email,
            'note' => $destinataire === null
                ? 'Email envoyé'
                : 'Email envoyé à '.$destinataire->nom,
            'date_evenement' => now(),
        ]);

        // Auteur d'origine, jamais assignable en masse (Phase 4 §3.6).
        $interaction->utilisateur_id = $request->user()->id;
        $interaction->save();

        return redirect()
            ->route('relances.create', $contact)
            ->with('status', 'email-consigne');
    }

    /**
     * L'écran d'ajout d'adresse (§3.5). Une seule raison d'exister : sans
     * adresse, il n'y a pas d'email à préparer.
     */
    public function adresse(Request $request, string $contact, string $interlocuteur): View
    {
        $contact = $this->contactVisible($request, $contact);

        return view('emails.ajouter-adresse', [
            'contact' => $contact,
            'interlocuteur' => $contact->interlocuteurs()->findOrFail($interlocuteur),
        ]);
    }

    /**
     * Enregistre l'adresse SUR LA FICHE de l'interlocuteur, puis ramène au flux
     * d'envoi avec la personne déjà choisie : le détour ne se reproduira pas la
     * fois suivante.
     */
    public function enregistrerAdresse(AdresseInterlocuteurRequest $request, string $interlocuteur): RedirectResponse
    {
        $interlocuteur = $this->interlocuteurVisible($request, $interlocuteur);

        // Le modèle Interlocuteur normalise l'adresse en minuscules à l'écriture.
        $interlocuteur->update($request->validated());

        return redirect()->route('emails.choix', [
            'contact' => $interlocuteur->contact,
            'interlocuteur' => $interlocuteur,
        ]);
    }

    /**
     * Les interlocuteurs joignables par email, la personne vue le plus récemment
     * en tête — celle à qui on écrit presque toujours (reprend le tri de la
     * Phase 4 §3.7).
     *
     * @return Collection<int, Interlocuteur>
     */
    private function destinatairesPossibles(Contact $contact): Collection
    {
        return $contact->interlocuteurs()
            ->whereNotNull('email')
            ->parVueRecente()
            ->get();
    }

    /**
     * Un interlocuteur de CE contact, ou null si la pharmacie n'a personne.
     *
     * La recherche est scopée sur la relation : un identifiant d'une autre
     * pharmacie ne remonte rien. Dans ce cas — comme lorsque rien n'est demandé
     * — on RETOMBE sur le destinataire par défaut de ce contact plutôt que de
     * renvoyer null. Un paramètre trafiqué ne doit ni faire écrire à côté, ni
     * casser un flux par ailleurs légitime : il est simplement sans effet.
     */
    private function destinataireDuContact(Contact $contact, int $interlocuteur): ?Interlocuteur
    {
        $defaut = fn (): ?Interlocuteur => $this->destinatairesPossibles($contact)->first();

        if ($interlocuteur <= 0) {
            return $defaut();
        }

        return $contact->interlocuteurs()->find($interlocuteur) ?? $defaut();
    }

    /**
     * Le modèle demandé, SCOPÉ à l'utilisateur connecté, ou null quand on écrit
     * sans modèle. Un identifiant étranger n'est pas ignoré en silence : il
     * donne un 404, car partir du texte d'un collègue n'est pas un accident
     * bénin comme peut l'être une relance déjà close.
     */
    private function modeleDeLUtilisateur(Request $request): ?ModeleEmail
    {
        $identifiant = $request->integer('modele');

        if ($identifiant <= 0) {
            return null;
        }

        return ModeleEmail::query()
            ->appartenantA($request->user())
            ->findOrFail($identifiant);
    }

    /**
     * Le chemin quand il manque une adresse : vers l'ajout si une personne
     * existe, vers la création d'un interlocuteur s'il n'y en a aucune. La
     * maquette ne montre que le premier cas ; le second est le même besoin, un
     * cran plus tôt, et réutilise l'écran de la Phase 3 plutôt que d'en inventer
     * un.
     */
    private function detourVersUneAdresse(Contact $contact, ?Interlocuteur $interlocuteur = null): RedirectResponse
    {
        $interlocuteur ??= $contact->interlocuteurs()->parVueRecente()->first();

        if ($interlocuteur === null) {
            return redirect()
                ->route('interlocuteurs.create', $contact)
                ->with('status', 'email-sans-interlocuteur');
        }

        return redirect()->route('emails.adresse', [
            'contact' => $contact,
            'interlocuteur' => $interlocuteur,
        ]);
    }

    /**
     * Résout un contact visible par l'utilisateur (ou 404), puis vérifie la
     * policy : écrire depuis une fiche, c'est agir sur le contact (update).
     */
    private function contactVisible(Request $request, string $contact): Contact
    {
        $contact = Contact::query()->visiblePar($request->user())->findOrFail($contact);
        $this->authorize('update', $contact);

        return $contact;
    }

    /**
     * Résout un interlocuteur dont le contact parent est visible, ou 404 — même
     * garde que l'InterlocuteurController de la Phase 3.
     */
    private function interlocuteurVisible(Request $request, string $interlocuteur): Interlocuteur
    {
        $user = $request->user();

        $interlocuteur = Interlocuteur::query()
            ->whereHas('contact', fn (Builder $q) => $q->visiblePar($user))
            ->with('contact')
            ->findOrFail($interlocuteur);

        $this->authorize('update', $interlocuteur);

        return $interlocuteur;
    }
}
