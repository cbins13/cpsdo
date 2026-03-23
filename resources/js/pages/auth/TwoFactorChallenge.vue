<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { resend } from '@/actions/App/Http/Controllers/Auth/SmsChallengeController';

const code = ref<string>('');
const resending = ref(false);
const resendCooldown = ref(0);
const resendMessage = ref('');

let cooldownInterval: ReturnType<typeof setInterval> | null = null;

const resendCode = () => {
    if (resendCooldown.value > 0 || resending.value) return;

    resending.value = true;
    resendMessage.value = '';

    router.post(resend.url(), {}, {
        preserveScroll: true,
        onSuccess: () => {
            resendMessage.value = 'A new verification code has been sent to your phone.';
            resendCooldown.value = 60;

            cooldownInterval = setInterval(() => {
                resendCooldown.value--;
                if (resendCooldown.value <= 0) {
                    clearInterval(cooldownInterval!);
                    cooldownInterval = null;
                }
            }, 1000);
        },
        onError: () => {
            resendMessage.value = 'Failed to resend code. Please try again.';
        },
        onFinish: () => {
            resending.value = false;
        },
    });
};
</script>

<template>
    <AuthLayout
        title="Verification Code"
        description="Enter the 6-digit confirmation code texted to you."
    >
        <Head title="Verification Code" />

        <div class="space-y-6">
            <template>
                <Form
                    action="/two-factor-challenge"
                    method="post"
                    class="space-y-4"
                    reset-on-error
                    @error="code = ''"
                    #default="{ errors, processing }"
                >
                    <input type="hidden" name="code" :value="code" />
                    <div
                        class="flex flex-col items-center justify-center space-y-3 text-center"
                    >
                        <div class="flex w-full items-center justify-center">
                            <InputOTP
                                id="otp"
                                v-model="code"
                                :maxlength="6"
                                :disabled="processing"
                                autofocus
                            >
                                <InputOTPGroup>
                                    <InputOTPSlot
                                        v-for="index in 6"
                                        :key="index"
                                        :index="index - 1"
                                    />
                                </InputOTPGroup>
                            </InputOTP>
                        </div>
                        <InputError :message="errors.code" />
                    </div>
                    <Button type="submit" class="w-full" :disabled="processing"
                        >Continue</Button
                    >
                </Form>
            </template>

            <div class="mt-4 text-center">
                <p v-if="resendMessage" class="mb-2 text-sm" :class="resendMessage.includes('Failed') ? 'text-red-600' : 'text-green-600'">
                    {{ resendMessage }}
                </p>
                <button
                    type="button"
                    :disabled="resending || resendCooldown > 0"
                    class="text-sm text-primary underline hover:no-underline disabled:opacity-50 disabled:cursor-not-allowed"
                    @click="resendCode"
                >
                    <span v-if="resending">Sending...</span>
                    <span v-else-if="resendCooldown > 0">Resend code in {{ resendCooldown }}s</span>
                    <span v-else>Resend verification code</span>
                </button>
            </div>
        </div>
    </AuthLayout>
</template>
