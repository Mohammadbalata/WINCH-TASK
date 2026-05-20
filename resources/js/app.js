import './bootstrap';
import { createApp } from 'vue';
import OrdersDashboard from './components/OrdersDashboard.vue';

const mount = document.getElementById('app');
if (mount) {
    createApp(OrdersDashboard).mount(mount);
}
