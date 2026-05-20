<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';

const POLL_MS = 5000;

const orders = ref([]);
const loading = ref(false);
const error = ref(null);
const toast = ref(null);
const assigningId = ref(null);
let pollTimer = null;

async function fetchOrders() {
    loading.value = true;
    try {
        const res = await window.axios.get('/api/orders', {
            params: { status: 'pending', per_page: 25 },
        });
        orders.value = res.data.data;
        error.value = null;
    } catch (e) {
        error.value = 'Failed to fetch orders.';
    } finally {
        loading.value = false;
    }
}

async function assign(order) {
    assigningId.value = order.id;
    try {
        const res = await window.axios.post(`/api/orders/${order.id}/assign`);
        const { driver_name, distance_meters } = res.data.data;
        toast.value = {
            type: 'ok',
            text: `Order #${order.id} → ${driver_name} (${Math.round(distance_meters)} m)`,
        };
        await fetchOrders();
    } catch (e) {
        const msg = e.response?.data?.message || 'Assignment failed.';
        toast.value = { type: 'err', text: msg };
    } finally {
        assigningId.value = null;
        setTimeout(() => (toast.value = null), 4000);
    }
}

onMounted(() => {
    fetchOrders();
    pollTimer = setInterval(fetchOrders, POLL_MS);
});

onBeforeUnmount(() => {
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <div class="dashboard">
        <header class="dashboard__header">
            <h1>WINCH Dispatcher</h1>
            <div class="dashboard__meta">
                <span class="dot" :class="{ live: !loading }"></span>
                <span>{{ orders.length }} pending</span>
                <button class="refresh" :disabled="loading" @click="fetchOrders">
                    {{ loading ? 'Refreshing…' : 'Refresh' }}
                </button>
            </div>
        </header>

        <div v-if="toast" class="toast" :class="`toast--${toast.type}`">
            {{ toast.text }}
        </div>

        <div v-if="error" class="error">{{ error }}</div>

        <table class="orders" v-if="orders.length">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Created</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="o in orders" :key="o.id">
                    <td class="mono">#{{ o.id }}</td>
                    <td>{{ o.customer_name }}</td>
                    <td class="mono">{{ o.customer_phone }}</td>
                    <td class="muted">{{ new Date(o.created_at).toLocaleTimeString() }}</td>
                    <td>
                        <span class="badge">{{ o.status }}</span>
                    </td>
                    <td>
                        <button
                            class="assign"
                            :disabled="assigningId === o.id"
                            @click="assign(o)"
                        >
                            {{ assigningId === o.id ? 'Assigning…' : 'Assign' }}
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>

        <p v-else-if="!loading" class="empty">No pending orders.</p>
    </div>
</template>

<style scoped>
.dashboard {
    max-width: 960px;
    margin: 2rem auto;
    padding: 0 1.5rem;
    font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
    color: #1f2937;
}
.dashboard__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.25rem;
}
.dashboard__header h1 {
    font-size: 1.5rem;
    font-weight: 600;
    margin: 0;
}
.dashboard__meta {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 0.875rem;
    color: #4b5563;
}
.dot {
    width: 0.6rem;
    height: 0.6rem;
    border-radius: 50%;
    background: #9ca3af;
    display: inline-block;
}
.dot.live {
    background: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
}
.refresh {
    border: 1px solid #d1d5db;
    background: #fff;
    border-radius: 6px;
    padding: 0.35rem 0.75rem;
    cursor: pointer;
    font-size: 0.875rem;
}
.refresh:disabled {
    opacity: 0.6;
    cursor: progress;
}
.orders {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    overflow: hidden;
}
.orders th,
.orders td {
    text-align: left;
    padding: 0.65rem 0.85rem;
    border-bottom: 1px solid #f3f4f6;
    font-size: 0.875rem;
}
.orders th {
    background: #f9fafb;
    color: #6b7280;
    font-weight: 500;
    text-transform: uppercase;
    font-size: 0.7rem;
    letter-spacing: 0.05em;
}
.orders tr:last-child td {
    border-bottom: 0;
}
.mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    color: #374151;
}
.muted {
    color: #6b7280;
}
.badge {
    background: #fef3c7;
    color: #92400e;
    padding: 0.15rem 0.5rem;
    border-radius: 999px;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.assign {
    background: #2563eb;
    color: #fff;
    border: 0;
    border-radius: 6px;
    padding: 0.4rem 0.9rem;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 500;
}
.assign:hover:enabled {
    background: #1d4ed8;
}
.assign:disabled {
    background: #93c5fd;
    cursor: progress;
}
.empty {
    text-align: center;
    color: #6b7280;
    margin-top: 2rem;
}
.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 0.5rem 0.75rem;
    border-radius: 6px;
    margin-bottom: 1rem;
    font-size: 0.875rem;
}
.toast {
    padding: 0.6rem 0.9rem;
    border-radius: 6px;
    margin-bottom: 1rem;
    font-size: 0.875rem;
}
.toast--ok {
    background: #d1fae5;
    color: #065f46;
}
.toast--err {
    background: #fee2e2;
    color: #991b1b;
}
</style>
