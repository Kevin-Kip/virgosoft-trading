<template>
    <div class="min-h-screen bg-gray-100">
        <!-- Header -->
        <header class="bg-white shadow">
            <div
                class="mx-auto flex max-w-7xl items-center justify-between px-4 py-6 sm:px-6 lg:px-8"
            >
                <h1 class="text-3xl font-bold text-gray-900">
                    Trading Platform
                </h1>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">{{ user.name }}</span>
                    <button
                        @click="logout"
                        class="rounded bg-red-500 px-4 py-2 text-white hover:bg-red-600"
                    >
                        Logout
                    </button>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl py-6 sm:px-6 lg:px-8">
            <!-- Balances -->
            <div class="mb-8">
                <h2 class="mb-4 text-2xl font-bold">Wallet Balance</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-lg bg-white p-6 shadow">
                        <h3 class="text-lg font-semibold text-gray-600">
                            USD Balance
                        </h3>
                        <p class="text-3xl font-bold text-green-600">
                            ${{ formatNumber(user.balance) }}
                        </p>
                    </div>
                    <div
                        v-for="asset in assets"
                        :key="asset.symbol"
                        class="rounded-lg bg-white p-6 shadow"
                    >
                        <h3 class="text-lg font-semibold text-gray-600">
                            {{ asset.symbol }} Balance
                        </h3>
                        <p class="text-2xl font-bold">
                            {{ formatNumber(asset.amount) }}
                        </p>
                        <p class="text-sm text-gray-500">
                            Available:
                            {{
                                formatNumber(asset.amount - asset.locked_amount)
                            }}
                        </p>
                        <p class="text-sm text-gray-500">
                            Locked: {{ formatNumber(asset.locked_amount) }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <!-- Order Form -->
                <div class="lg:col-span-1">
                    <div class="rounded-lg bg-white p-6 shadow">
                        <h2 class="mb-4 text-xl font-bold">
                            Place Limit Order
                        </h2>
                        <form @submit.prevent="placeOrder">
                            <div class="space-y-4">
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Symbol</label
                                    >
                                    <select
                                        v-model="orderForm.symbol"
                                        class="mt-1 block w-full rounded-md border-gray-300 py-2 pr-10 pl-3 text-base focus:border-indigo-500 focus:ring-indigo-500 focus:outline-none sm:text-sm"
                                    >
                                        <option value="BTC">BTC</option>
                                        <option value="ETH">ETH</option>
                                    </select>
                                </div>

                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Side</label
                                    >
                                    <select
                                        v-model="orderForm.side"
                                        class="mt-1 block w-full rounded-md border-gray-300 py-2 pr-10 pl-3 text-base focus:border-indigo-500 focus:ring-indigo-500 focus:outline-none sm:text-sm"
                                    >
                                        <option value="buy">Buy</option>
                                        <option value="sell">Sell</option>
                                    </select>
                                </div>

                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Price (USD)
                                        <span class="text-sm text-gray-500"
                                            >per {{ orderForm.symbol }}</span
                                        >
                                    </label>
                                    <input
                                        v-model="orderForm.price"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        required
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                    />
                                </div>

                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Amount</label
                                    >
                                    <input
                                        v-model="orderForm.amount"
                                        type="number"
                                        step="0.00000001"
                                        min="0"
                                        required
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                    />
                                </div>

                                <div
                                    v-if="orderForm.price && orderForm.amount"
                                    class="rounded bg-gray-50 p-3"
                                >
                                    <p class="text-sm text-gray-600">
                                        Total:
                                        {{
                                            formatNumber(
                                                orderForm.price *
                                                    orderForm.amount,
                                            )
                                        }}
                                        USD
                                    </p>
                                    <p class="text-sm text-gray-600">
                                        Commission:
                                        {{
                                            formatNumber(
                                                orderForm.price *
                                                    orderForm.amount *
                                                    0.015,
                                            )
                                        }}
                                        USD
                                    </p>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="placingOrder"
                                    :class="[
                                        'w-full rounded-md border border-transparent px-4 py-2 text-sm font-medium text-white shadow-sm',
                                        orderForm.side === 'buy'
                                            ? 'bg-green-600 hover:bg-green-700 focus:ring-green-500'
                                            : 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
                                        placingOrder
                                            ? 'cursor-not-allowed opacity-50'
                                            : '',
                                    ]"
                                >
                                    {{
                                        placingOrder
                                            ? 'Placing...'
                                            : `Place ${orderForm.side.toUpperCase()} Order`
                                    }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Order Book -->
                <div class="lg:col-span-2">
                    <div class="rounded-lg bg-white p-6 shadow">
                        <h2 class="mb-4 text-xl font-bold">
                            Order Book - {{ selectedSymbol }}
                        </h2>

                        <div class="mb-4 flex space-x-4">
                            <button
                                v-for="symbol in ['BTC', 'ETH']"
                                :key="symbol"
                                @click="selectedSymbol = symbol"
                                :class="[
                                    'rounded px-4 py-2',
                                    selectedSymbol === symbol
                                        ? 'bg-indigo-600 text-white'
                                        : 'bg-gray-200 text-gray-700 hover:bg-gray-300',
                                ]"
                            >
                                {{ symbol }}
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <!-- Bids -->
                            <div>
                                <h3 class="mb-2 font-bold text-green-600">
                                    Bids (Buy)
                                </h3>
                                <div class="max-h-96 overflow-y-auto">
                                    <table
                                        class="min-w-full divide-y divide-gray-200"
                                    >
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th
                                                    class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                                >
                                                    Price
                                                </th>
                                                <th
                                                    class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                                >
                                                    Amount
                                                </th>
                                                <th
                                                    class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                                >
                                                    Total
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody
                                            class="divide-y divide-gray-200 bg-white"
                                        >
                                            <tr
                                                v-for="order in orderBook.bids"
                                                :key="order.id"
                                                class="hover:bg-green-50"
                                            >
                                                <td
                                                    class="px-3 py-2 font-medium whitespace-nowrap text-green-600"
                                                >
                                                    {{
                                                        formatNumber(
                                                            order.price,
                                                        )
                                                    }}
                                                </td>
                                                <td
                                                    class="px-3 py-2 whitespace-nowrap"
                                                >
                                                    {{
                                                        formatNumber(
                                                            order.remaining_amount,
                                                        )
                                                    }}
                                                </td>
                                                <td
                                                    class="px-3 py-2 whitespace-nowrap"
                                                >
                                                    {{
                                                        formatNumber(
                                                            order.price *
                                                                order.remaining_amount,
                                                        )
                                                    }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Asks -->
                            <div>
                                <h3 class="mb-2 font-bold text-red-600">
                                    Asks (Sell)
                                </h3>
                                <div class="max-h-96 overflow-y-auto">
                                    <table
                                        class="min-w-full divide-y divide-gray-200"
                                    >
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th
                                                    class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                                >
                                                    Price
                                                </th>
                                                <th
                                                    class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                                >
                                                    Amount
                                                </th>
                                                <th
                                                    class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                                >
                                                    Total
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody
                                            class="divide-y divide-gray-200 bg-white"
                                        >
                                            <tr
                                                v-for="order in orderBook.asks"
                                                :key="order.id"
                                                class="hover:bg-red-50"
                                            >
                                                <td
                                                    class="px-3 py-2 font-medium whitespace-nowrap text-red-600"
                                                >
                                                    {{
                                                        formatNumber(
                                                            order.price,
                                                        )
                                                    }}
                                                </td>
                                                <td
                                                    class="px-3 py-2 whitespace-nowrap"
                                                >
                                                    {{
                                                        formatNumber(
                                                            order.remaining_amount,
                                                        )
                                                    }}
                                                </td>
                                                <td
                                                    class="px-3 py-2 whitespace-nowrap"
                                                >
                                                    {{
                                                        formatNumber(
                                                            order.price *
                                                                order.remaining_amount,
                                                        )
                                                    }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Orders -->
            <div class="mt-8">
                <div class="rounded-lg bg-white p-6 shadow">
                    <h2 class="mb-4 text-xl font-bold">Your Orders</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Symbol
                                    </th>
                                    <th
                                        class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Side
                                    </th>
                                    <th
                                        class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Price
                                    </th>
                                    <th
                                        class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Amount
                                    </th>
                                    <th
                                        class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Filled
                                    </th>
                                    <th
                                        class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Status
                                    </th>
                                    <th
                                        class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Fee
                                    </th>
                                    <th
                                        class="px-3 py-2 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr v-for="order in userOrders" :key="order.id">
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        {{ order.symbol }}
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <span
                                            :class="[
                                                'inline-flex rounded-full px-2 text-xs leading-5 font-semibold',
                                                order.side === 'buy'
                                                    ? 'bg-green-100 text-green-800'
                                                    : 'bg-red-100 text-red-800',
                                            ]"
                                        >
                                            {{ order.side.toUpperCase() }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        {{ formatNumber(order.price) }}
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        {{ formatNumber(order.amount) }}
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        {{ formatNumber(order.filled_amount) }}
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <span
                                            :class="[
                                                'inline-flex rounded-full px-2 text-xs leading-5 font-semibold',
                                                order.status === 'open'
                                                    ? 'bg-blue-100 text-blue-800'
                                                    : order.status === 'filled'
                                                      ? 'bg-green-100 text-green-800'
                                                      : 'bg-gray-100 text-gray-800',
                                            ]"
                                        >
                                            {{ order.status.toUpperCase() }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        {{ formatNumber(order.fee) }}
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <button
                                            v-if="order.status === 'open'"
                                            @click="cancelOrder(order.id)"
                                            class="text-red-600 hover:text-red-900"
                                        >
                                            Cancel
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>

<script setup>
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { onMounted, onUnmounted, reactive, ref, watch } from 'vue';

const props = defineProps({
    user: Object,
    initialAssets: Array,
});

// const toast = useToast();
const user = ref(props.user);
const assets = ref(props.initialAssets);
const orderBook = reactive({ bids: [], asks: [] });
const userOrders = ref([]);
const selectedSymbol = ref('BTC');
const placingOrder = ref(false);

const orderForm = reactive({
    symbol: 'BTC',
    side: 'buy',
    price: '',
    amount: '',
});

// Format numbers
const formatNumber = (num) => {
    if (!num) return '0';
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 8,
    }).format(num);
};

// Fetch data
const fetchOrderBook = async () => {
    try {
        const response = await axios.get(
            `/api/orders?symbol=${selectedSymbol.value}`,
        );
        orderBook.bids = response.data.bids;
        orderBook.asks = response.data.asks;
    } catch (error) {
        console.error('Error fetching order book:', error);
    }
};

const fetchUserOrders = async () => {
    try {
        const response = await axios.get('/api/user-orders');
        userOrders.value = response.data.data;
    } catch (error) {
        console.error('Error fetching user orders:', error);
    }
};

const fetchProfile = async () => {
    try {
        const response = await axios.get('/api/profile');
        user.value = response.data.user;
        assets.value = response.data.assets;
    } catch (error) {
        console.error('Error fetching profile:', error);
    }
};

// Place order
const placeOrder = async () => {
    placingOrder.value = true;
    try {
        await axios.post('/api/orders', orderForm);
        // toast.success('Order placed successfully');
        alert('Order placed successfully');

        // Reset form
        orderForm.price = '';
        orderForm.amount = '';

        // Refresh data
        await Promise.all([
            fetchOrderBook(),
            fetchUserOrders(),
            fetchProfile(),
        ]);
    } catch (error) {
        console.error('Error placing order:', error);
        // toast.error(error.response?.data?.error || 'Failed to place order');
        alert(error.response?.data?.error || 'Failed to place order');
    } finally {
        placingOrder.value = false;
    }
};

// Cancel order
const cancelOrder = async (orderId) => {
    try {
        await axios.post(`/api/orders/${orderId}/cancel`);
        // toast.success('Order cancelled successfully');
        alert('Order cancelled successfully');

        // Refresh data
        await Promise.all([
            fetchOrderBook(),
            fetchUserOrders(),
            fetchProfile(),
        ]);
    } catch (error) {
        // toast.error(error.response?.data?.error || 'Failed to cancel order');
        alert(error.response?.data?.error || 'Failed to cancel order');
    }
};

// Setup real-time
let echo = null;

const setupRealTime = () => {
    if (window.Echo) {
        echo = window.Echo;

        // Listen for order matched events
        echo.private(`user.${user.value.id}`).listen(
            '.order.matched',
            (data) => {
                // toast.success('Your order has been matched!');
                alert('Your order has been matched!');

                // Refresh all data
                fetchOrderBook();
                fetchUserOrders();
                fetchProfile();
            },
        );
    }
};

// Watch for symbol changes
watch(selectedSymbol, () => {
    fetchOrderBook();
});

// Lifecycle
onMounted(async () => {
    await Promise.all([fetchOrderBook(), fetchUserOrders()]);

    setupRealTime();
});

onUnmounted(() => {
    if (echo) {
        echo.leave(`user.${user.value.id}`);
    }
});

const logout = () => {
    router.post('/logout');
};

onMounted(async () => {
    await initializeCsrf()
})
</script>
