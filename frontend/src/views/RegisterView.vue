<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import BrandMark from '@/components/BrandMark.vue';
import { useAuth } from '@/composables/useAuth';
import { errorMessage, validationErrors } from '@/api/http';

const router = useRouter();
const route = useRoute();
const { register } = useAuth();

const form = reactive({ name: '', email: '', password: '', password_confirmation: '', remember: true });
const errors = ref({});
const failure = ref(null);
const busy = ref(false);

async function submit() {
    busy.value = true;
    errors.value = {};
    failure.value = null;

    try {
        await register(form);

        const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')
            ? route.query.redirect
            : '/';

        router.replace(redirect);
    } catch (error) {
        errors.value = validationErrors(error);

        if (error.response?.status === 429) {
            failure.value = 'Too many attempts. Wait a minute, then try again.';
        } else if (!Object.keys(errors.value).length) {
            failure.value = errorMessage(error);
        }
    } finally {
        busy.value = false;
    }
}

</script>

<template>
    <div class="auth-wrap">
        <form class="auth-card" @submit.prevent="submit">
            <BrandMark />
            <h1>Create an account</h1>
            <p class="auth-sub">Join Verdant to start monitoring your rooms.</p>

            <p v-if="failure || errors.name || errors.email || errors.password" class="auth-error" role="alert">{{ failure || errors.name || errors.email || errors.password }}</p>

            <label class="auth-field">
                Name
                <input v-model="form.name" type="text" autocomplete="name" required autofocus>
                <span v-if="errors.name" class="field-error">{{ errors.name }}</span>
            </label>
            <label class="auth-field">
                Email
                <input v-model="form.email" type="email" autocomplete="username" required>
                <span v-if="errors.email" class="field-error">{{ errors.email }}</span>
            </label>
            <label class="auth-field">
                Password
                <input v-model="form.password" type="password" autocomplete="new-password" required>
                <span v-if="errors.password" class="field-error">{{ errors.password }}</span>
            </label>
            <label class="auth-field">
                Confirm password
                <input v-model="form.password_confirmation" type="password" autocomplete="new-password" required>
                <span v-if="errors.password_confirmation" class="field-error">{{ errors.password_confirmation }}</span>
            </label>
            <label class="auth-remember">
                <input v-model="form.remember" type="checkbox"> Keep me signed in
            </label>

            <button type="submit" class="save-btn" :disabled="busy">{{ busy ? 'Creating account…' : 'Create account' }}</button>

            <div class="auth-divider">
                <span>or</span>
            </div>

            <p class="auth-hint">
                Already have an account?
                <router-link :to="{ name: 'login', query: route.query.redirect ? { redirect: route.query.redirect } : {} }" class="auth-link">Sign in</router-link>
            </p>
        </form>
    </div>
</template>
