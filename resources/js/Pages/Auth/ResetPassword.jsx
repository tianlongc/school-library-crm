import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Button, Form, Input } from 'antd';

export default function ResetPassword({ token, email }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit = () => {
        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    const footer = (
        <p className="rimbun-auth-footer-prompt">
            Ready to sign in?{' '}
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
            title="Choose a new password"
            description="Set a strong password for your Rimbun account that you do not reuse elsewhere."
            footer={footer}
        >
            <Head title="Reset password" />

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
                        spellCheck={false}
                        value={data.email}
                        onChange={(event) =>
                            setData('email', event.target.value)
                        }
                    />
                </Form.Item>

                <Form.Item
                    htmlFor="password"
                    label="Password"
                    validateStatus={errors.password ? 'error' : undefined}
                    help={errors.password}
                >
                    <Input.Password
                        id="password"
                        name="password"
                        autoComplete="new-password"
                        autoFocus
                        value={data.password}
                        onChange={(event) =>
                            setData('password', event.target.value)
                        }
                    />
                </Form.Item>

                <Form.Item
                    htmlFor="password_confirmation"
                    label="Confirm password"
                    validateStatus={
                        errors.password_confirmation ? 'error' : undefined
                    }
                    help={errors.password_confirmation}
                >
                    <Input.Password
                        id="password_confirmation"
                        name="password_confirmation"
                        autoComplete="new-password"
                        value={data.password_confirmation}
                        onChange={(event) =>
                            setData('password_confirmation', event.target.value)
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
                    Reset password
                </Button>
            </Form>
        </GuestLayout>
    );
}
