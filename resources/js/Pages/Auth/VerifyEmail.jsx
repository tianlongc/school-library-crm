import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Alert, Button, Flex } from 'antd';

export default function VerifyEmail({ status }) {
    const { post, processing } = useForm({});

    const footer = (
        <Flex align="center" justify="space-between" gap={12} wrap>
            <span className="rimbun-auth-footer-note-inline">
                Using a different account?
            </span>
            <Link
                href={route('logout')}
                method="post"
                as="button"
                className="rimbun-auth-logout-btn"
            >
                Sign out
            </Link>
        </Flex>
    );

    return (
        <GuestLayout
            title="Verify your email"
            description="Open the verification link we sent before entering the Rimbun library workspace."
            footer={footer}
        >
            <Head title="Email verification" />

            <Alert
                className="auth-alert"
                type="info"
                title="Check your inbox"
                description="If the message has not arrived, check your spam folder or send another verification email."
                showIcon
            />

            {status === 'verification-link-sent' && (
                <Alert
                    className="auth-alert"
                    type="success"
                    title="Verification email sent"
                    description="A new verification link has been sent to the email address you provided during registration."
                    showIcon
                />
            )}

            <Button
                block
                size="large"
                type="primary"
                loading={processing}
                onClick={() => post(route('verification.send'))}
            >
                Resend verification email
            </Button>
        </GuestLayout>
    );
}
