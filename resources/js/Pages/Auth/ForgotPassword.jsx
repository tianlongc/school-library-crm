import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Alert, Button, Form, Input } from 'antd';

export default function ForgotPassword({ status }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit = () => {
        post(route('password.email'));
    };

    const footer = (
        <p className="rimbun-auth-footer-prompt">
            Remembered your password?{' '}
            <Link
                href={route('login')}
                prefetch
                className="rimbun-auth-link"
            >
                Back to sign in
            </Link>
        </p>
    );

    return (
        <GuestLayout
            title="Reset your password"
            description="We will send a secure reset link to your Rimbun account email."
            footer={footer}
        >
            <Head title="Forgot password" />

            {status && (
                <Alert
                    className="auth-alert"
                    type="success"
                    title={status}
                    showIcon
                />
            )}

            <Form
                layout="vertical"
                size="large"
                onFinish={submit}
                requiredMark={false}
            >
                <Form.Item
                    htmlFor="email"
                    label="Email"
                    validateStatus={errors.email ? 'error' : undefined}
                    help={errors.email}
                >
                    <Input
                        id="email"
                        name="email"
                        type="email"
                        autoComplete="username"
                        autoFocus
                        spellCheck={false}
                        placeholder="you@school.edu.my"
                        value={data.email}
                        onChange={(event) =>
                            setData('email', event.target.value)
                        }
                    />
                </Form.Item>

                <Button
                    block
                    size="large"
                    htmlType="submit"
                    loading={processing}
                    type="primary"
                >
                    Send reset link
                </Button>
            </Form>
        </GuestLayout>
    );
}
