// import '../css/app.css';
import './layout/theme';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import 'bootstrap';
import feather from 'feather-icons';

import './auth/password-toggle';
import './layout/sidebar';
import './layout/navigation';
import.meta.glob('./components/*.js', { eager: true });

Alpine.plugin(collapse);

window.Alpine = Alpine;

Alpine.start();

window.feather = feather;

document.addEventListener('DOMContentLoaded', () => feather.replace());