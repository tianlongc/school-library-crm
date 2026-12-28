import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Alert, Button, Checkbox, Flex, Form, Input } from 'antd';

function ForwardArrowIcon() {
    return (
        <svg
            width="14"
            height="14"
            viewBox="0 0 16 16"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <path
                d="M3.5 8H12.5M12.5 8L8.75 4.25M12.5 8L8.75 11.75"
                stroke="currentColor"
                strokeWidth="1.6"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}

export default function Login({ status, canResetPassword }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const canRegister =
        typeof route === 'function' && route().has('register');

    const submit = () => {
        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    const footer = (
        <>
            {canRegister && (
                <p className="rimbun-auth-footer-prompt">
                    New to Rimbun?{' '}
                    <Link
                        href={route('register')}
                        prefetch
                        className="rimbun-auth-link"
                    >
                        <span>Create a member account</span>
                        <ForwardArrowIcon />
                    </Link>
                </p>
            )}
            <p className="rimbun-auth-footer-note">
                Staff roles are assigned by an administrator.
            </p>
        </>
    );

    return (
        <GuestLayout
            title="Sign in to Rimbun"
            description="Use your school email and password to open your dashboard."
            footer={footer}
        >
            <Head title="Sign in" />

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

                <Form.Item
                    htmlFor="password"
                    label="Password"
                    validateStatus={errors.password ? 'error' : undefined}
                    help={errors.password}
                >
                    <Input.Password
                        id="password"
                        name="password"
                        autoComplete="current-password"
                        value={data.password}
                        onChange={(event) =>
                            setData('password', event.target.value)
                        }
                    />
                </Form.Item>

                <Flex
                    align="center"
                    justify="space-between"
                    gap={12}
                    wrap
                    className="rimbun-auth-meta-row"
                >
                    <Checkbox
                        name="remember"
                        checked={data.remember}
                        onChange={(event) =>
                            setData('remember', event.target.checked)
                        }
                    >
                        Remember me
                    </Checkbox>

                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            prefetch
                            className="rimbun-auth-link text-sm"
                        >
                            Forgot password?
                        </Link>
                    )}
                </Flex>

                <Button
                    block
                    size="large"
                    htmlType="submit"
                    loading={processing}
                    type="primary"
                >
                    Sign in
                </Button>
            </Form>
        </GuestLayout>
    );
}
