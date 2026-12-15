import axios from 'axios';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { registerStorefront } from './storefront';
import { registerStoreToasts } from './store-toasts';
import { registerBrazilianMasks } from './brazilian-masks';
import { registerCookieConsent } from './cookie-consent';
import { registerStoreAnalytics } from './store-analytics';
import { productGallery } from './product-gallery';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
registerStorefront(Alpine);
registerStoreToasts(Alpine);
registerBrazilianMasks();
registerStoreAnalytics(registerCookieConsent());
Alpine.data('productGallery', productGallery);
Livewire.start();
