import './bootstrap';

import Alpine from 'alpinejs';

// Alpine est exposé sur window pour faciliter le débogage et l'ajout
// futur de composants/directives globaux.
window.Alpine = Alpine;

Alpine.start();
