<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\artisan;

/*
|--------------------------------------------------------------------------
| Commande quotidienne (§3.7).
|
| Elle doit exister, être planifiée, être testable — et n'envoyer AUCUNE
| notification. Elle ne stocke pas le retard : il reste calculé.
|--------------------------------------------------------------------------
*/

function relanceDue(int $joursDeRetard = 0): Tache
{
    $agent = User::factory()->for(Entreprise::factory())->create();

    return Tache::factory()
        ->for(Contact::factory()->for($agent, 'utilisateur')->create())
        ->create(['echeance' => today()->subDays($joursDeRetard)]);
}

it('relève les relances dues et celles en retard', function () {
    relanceDue(3);        // en retard
    relanceDue(0);        // due aujourd'hui
    Tache::factory()      // à venir : hors relevé
        ->for(Contact::factory()->for(User::factory()->for(Entreprise::factory())->create(), 'utilisateur')->create())
        ->aVenir()
        ->create();

    artisan('piste:releve-relances')
        ->expectsOutputToContain('2 relance(s) à traiter, dont 1 en retard.')
        ->assertSuccessful();
});

it('n\'écrit rien : le retard reste calculé, jamais stocké', function () {
    $relance = relanceDue(3);

    // Relu depuis la base, pour comparer deux photos de la MÊME ligne.
    $avant = $relance->fresh()->getAttributes();
    ksort($avant);

    artisan('piste:releve-relances')->assertSuccessful();

    $apres = $relance->refresh()->getAttributes();
    ksort($apres);

    // Aucune colonne n'a bougé — et il n'existe aucune colonne « retard » à
    // recalculer : c'est ce qui rend Ma journée incapable de mentir le jour où
    // cette commande échoue.
    expect($apres)->toBe($avant);
});

it('n\'envoie aucune notification', function () {
    Notification::fake();

    relanceDue(5);

    artisan('piste:releve-relances')->assertSuccessful();

    Notification::assertNothingSent();
});

it('est planifiée une fois par jour', function () {
    $evenements = collect(app(Schedule::class)->events())
        ->filter(fn (Event $evenement) => str_contains($evenement->command ?? '', 'piste:releve-relances'));

    expect($evenements)->toHaveCount(1)
        ->and($evenements->first()->expression)->toBe('0 4 * * *');
});
