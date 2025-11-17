import './bootstrap';
import { createApp } from 'vue';
import AuthWrapper from './components/AuthWrapper.vue';

const app = createApp(AuthWrapper);
app.mount('#app');

