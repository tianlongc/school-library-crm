import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import { Alert, Form, Input, Modal } from 'antd';
import { useId, useState } from 'react';

export default function CommunityReasonModal({
    title,
    submitText,
    label = 'Reason',
    errorField = 'reason',
    onSubmit,
    onCancel,
}) {
    const [form] = Form.useForm();
    const [submitting, setSubmitting] = useState(false);
    const [errorMessage, setErrorMessage] = useState('');
    const inputId = useId();

    const submit = async ({ reason }) => {
        if (submitting) {
            return;
        }

        setSubmitting(true);
        setErrorMessage('');

        try {
            await onSubmit(reason.trim());
            onCancel();
        } catch (error) {
            const fieldErrors = error.errors?.[errorField];

            if (fieldErrors) {
                form.setFields([{
                    name: 'reason',
                    errors: Array.isArray(fieldErrors)
                        ? fieldErrors
                        : [fieldErrors],
                }]);
            } else {
                setErrorMessage(
                    getRequestErrorMessage(error, 'The request failed. Try again.'),
                );
            }
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <Modal
            open
            title={title}
            okText={submitText}
            confirmLoading={submitting}
            cancelButtonProps={{ disabled: submitting }}
            closable={!submitting}
            keyboard={!submitting}
            mask={{ closable: !submitting }}
            onOk={() => form.submit()}
            onCancel={() => {
                if (!submitting) {
                    onCancel();
                }
            }}
        >
            {errorMessage && (
                <Alert
                    type="error"
                    showIcon
                    title={errorMessage}
                    style={{ marginBottom: 16 }}
                />
            )}

            <Form
                form={form}
                layout="vertical"
                disabled={submitting}
                onFinish={submit}
            >
                <Form.Item
                    name="reason"
                    label={label}
                    htmlFor={inputId}
                    rules={[
                        {
                            required: true,
                            whitespace: true,
                            message: 'Enter a reason.',
                        },
                        {
                            min: 5,
                            max: 1000,
                            transform: (value) => value?.trim(),
                            message: 'Use between 5 and 1,000 characters.',
                        },
                    ]}
                >
                    <Input.TextArea
                        id={inputId}
                        autoFocus
                        rows={4}
                        maxLength={1000}
                        showCount
                    />
                </Form.Item>
            </Form>
        </Modal>
    );
}