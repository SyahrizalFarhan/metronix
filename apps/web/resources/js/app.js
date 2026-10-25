import '../css/app.css';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import 'bootstrap';
import feather from 'feather-icons';

import './auth/password-toggle';
import './layout/theme';
import './layout/sidebar';
import './layout/navigation';

Alpine.plugin(collapse);

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('DOMContentLoaded', () => feather.replace());