import './bootstrap';
import './assignment-editor';
import './assessment-visibility';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

window.Alpine = Alpine;

Alpine.plugin(collapse);
Alpine.start();
