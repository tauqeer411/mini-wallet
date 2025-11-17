<template>
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-semibold text-gray-700 mb-4">Send Money</h2>
        
        <form @submit.prevent="handleSubmit" class="space-y-4">
            <div>
                <label for="receiver_id" class="block text-sm font-medium text-gray-700 mb-1">
                    Recipient User ID
                </label>
                <input
                    id="receiver_id"
                    v-model.number="form.receiver_id"
                    type="number"
                    min="1"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    :class="{ 'border-red-500': errors.receiver_id }"
                    placeholder="Enter recipient user ID"
                />
                <p v-if="errors.receiver_id" class="mt-1 text-sm text-red-600">
                    {{ errors.receiver_id }}
                </p>
            </div>

            <div>
                <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">
                    Amount
                </label>
                <div class="relative">
                    <span class="absolute left-3 top-2 text-gray-500">$</span>
                    <input
                        id="amount"
                        v-model.number="form.amount"
                        type="number"
                        step="0.01"
                        min="0.01"
                        required
                        class="w-full pl-7 pr-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        :class="{ 'border-red-500': errors.amount }"
                        placeholder="0.00"
                    />
                </div>
                <p v-if="errors.amount" class="mt-1 text-sm text-red-600">
                    {{ errors.amount }}
                </p>
                <p v-if="form.amount > 0" class="mt-1 text-xs text-gray-500">
                    Commission (1.5%): {{ formatCurrency(form.amount * 0.015) }} | 
                    Total: {{ formatCurrency(form.amount * 1.015) }}
                </p>
            </div>

            <div v-if="message" 
                 :class="messageType === 'success' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800'"
                 class="p-3 rounded-md text-sm">
                {{ message }}
            </div>

            <button
                type="submit"
                :disabled="submitting"
                class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
                <span v-if="submitting">Sending...</span>
                <span v-else>Send Money</span>
            </button>
        </form>
    </div>
</template>

<script setup>
import { ref, reactive } from 'vue';
import axios from 'axios';

const emit = defineEmits(['transfer-success', 'transfer-error']);

const form = reactive({
    receiver_id: null,
    amount: null,
});

const errors = ref({});
const message = ref('');
const messageType = ref('');
const submitting = ref(false);

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount);
};

const clearMessages = () => {
    message.value = '';
    messageType.value = '';
    errors.value = {};
};

const handleSubmit = async () => {
    clearMessages();
    submitting.value = true;

    try {
        const response = await axios.post('/api/transactions', {
            receiver_id: form.receiver_id,
            amount: form.amount,
        });

        message.value = 'Transfer completed successfully!';
        messageType.value = 'success';
        
        // Reset form
        form.receiver_id = null;
        form.amount = null;

        emit('transfer-success', response.data.transaction);

        // Clear success message after 3 seconds
        setTimeout(() => {
            message.value = '';
        }, 3000);
    } catch (error) {
        if (error.response?.status === 422) {
            // Validation errors
            const validationErrors = error.response.data.errors || {};
            errors.value = {};
            
            Object.keys(validationErrors).forEach(key => {
                errors.value[key] = Array.isArray(validationErrors[key]) 
                    ? validationErrors[key][0] 
                    : validationErrors[key];
            });

            message.value = error.response.data.message || 'Validation failed';
            messageType.value = 'error';
        } else {
            message.value = error.response?.data?.message || 'An error occurred. Please try again.';
            messageType.value = 'error';
        }

        emit('transfer-error', error);
    } finally {
        submitting.value = false;
    }
};
</script>

