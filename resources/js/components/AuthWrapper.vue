<template>
    <div>
        <div v-if="!isAuthenticated">
            <login-form 
                v-if="!showRegister"
                @login-success="handleLoginSuccess"
                @switch-to-register="showRegister = true"
            ></login-form>
            <register-form 
                v-else
                @register-success="handleRegisterSuccess"
                @switch-to-login="showRegister = false"
            ></register-form>
        </div>
        <wallet-app v-else></wallet-app>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import LoginForm from './LoginForm.vue';
import RegisterForm from './RegisterForm.vue';
import WalletApp from './WalletApp.vue';

const isAuthenticated = ref(false);
const showRegister = ref(false);

const checkAuth = async () => {
    const token = localStorage.getItem('auth_token');
    if (token) {
        try {
            await axios.get('/api/user');
            isAuthenticated.value = true;
        } catch (error) {
            localStorage.removeItem('auth_token');
            isAuthenticated.value = false;
        }
    }
};

const handleLoginSuccess = () => {
    isAuthenticated.value = true;
};

const handleRegisterSuccess = () => {
    isAuthenticated.value = true;
};

onMounted(() => {
    checkAuth();
});
</script>

