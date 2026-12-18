import { jsonRequest } from '@/Utils/jsonRequest';
import { getLaravelValidationErrors } from '@/Utils/laravelValidation';
import { getRequestErrorMessage } from '@/Utils/requestErrorMessage';
import { BookOutlined, PictureOutlined } from '@ant-design/icons';
import { useForm, usePage } from '@inertiajs/react';
import {
    Alert,
    App as AntdApp,
    Avatar,
    Button,
    Form,
    Image,
    Input,
    Select,
    Tag,
    Typography,
    Upload,
} from 'antd';
import { useEffect, useRef, useState } from 'react';

export default function CreatePostCard({ bookOptions, onCreated }) {
    const { message } = AntdApp.useApp();
    const { auth } = usePage().props;
    const authorName = auth?.user?.name?.trim() || 'You';
    const authorInitial = authorName.charAt(0).toUpperCase();

    const { data, setData, errors, setError, clearErrors, reset } = useForm({
        body: '',
        book_id: null,
    });

    const [submitting, setSubmitting] = useState(false);
    const [requestError, setRequestError] = useState('');
    const [fileList, setFileList] = useState([]);
    const [previewImage, setPreviewImage] = useState('');
    const [previewOpen, setPreviewOpen] = useState(false);
    const [showBookPicker, setShowBookPicker] = useState(false);
    const [showImagePicker, setShowImagePicker] = useState(false);
    const [expanded, setExpanded] = useState(false);
    const bodyInputRef = useRef(null);
    const compactButtonRef = useRef(null);

    const minimizeComposer = () => {
        setExpanded(false);
        requestAnimationFrame(() => compactButtonRef.current?.focus());
    };

    useEffect(() => {
        if (expanded) {
            bodyInputRef.current?.focus();
        }
    }, [expanded]);

    const selectedBook = bookOptions.find(
        (book) => book.value === data.book_id,
    );

    const imageError =
        errors.images ??
        Object.entries(errors).find(([field]) =>
            field.startsWith('images.'),
        )?.[1];

    const clearImageErrors = () => {
        clearErrors(
            ...Object.keys(errors).filter(
                (field) => field === 'images' || field.startsWith('images.'),
            ),
        );
    };

    const handlePreview = async (file) => {
        if (!file.url && !file.preview) {
            file.preview = await new Promise((resolve, reject) => {
                const reader = new FileReader();

                reader.readAsDataURL(file.originFileObj ?? file);
                reader.onload = () => resolve(reader.result);
                reader.onerror = reject;
            });
        }

        setPreviewImage(file.url ?? file.preview);
        setPreviewOpen(true);
    };

    const submit = async () => {
        clearErrors();
        setRequestError('');
        setSubmitting(true);

        const formData = new FormData();

        formData.append('body', data.body.trim());

        if (data.book_id) {
            formData.append('book_id', String(data.book_id));
        }

        fileList.forEach((file) => {
            const upload = file.originFileObj ?? file;

            formData.append('images[]', upload);
        });

        try {
            const payload = await jsonRequest({
                url: route('member.community.posts.store'),
                method: 'POST',
                data: formData,
            });

            reset();
            setFileList([]);
            setShowBookPicker(false);
            setShowImagePicker(false);

            message.success(
                payload.message ?? 'Your post has been published.',
            );

            await onCreated?.(payload.post);
            setExpanded(false);
        } catch (error) {
            const validationErrors = getLaravelValidationErrors(error);

            if (validationErrors) {
                setError(validationErrors);
            } else {
                setRequestError(
                    getRequestErrorMessage(
                        error,
                        'Your post could not be published. Try again.',
                    ),
                );
            }
        } finally {
            setSubmitting(false);
        }
    };

    if (!expanded) {
        return (
            <div className="rm-composer">
                <button
                    aria-label="Write a community post"
                    className="rm-composer-collapsed"
                    onClick={() => setExpanded(true)}
                    ref={compactButtonRef}
                    type="button"
                >
                    <Avatar
                        aria-hidden="true"
                        className="rm-post-avatar"
                        size={30}
                    >
                        {authorInitial}
                    </Avatar>
                    <span>
                        {data.body.trim()
                            ? 'Continue writing your note…'
                            : 'Start a book discussion or share a recommendation…'}
                    </span>
                </button>
            </div>
        );
    }

    return (
        <div className="rm-composer">
            <Form layout="vertical" onFinish={submit} requiredMark={false}>
                {requestError && (
                    <Alert
                        className="mb-4"
                        type="error"
                        title={requestError}
                        showIcon
                    />
                )}

                <Form.Item
                    className="!mb-3"
                    label="Share with fellow readers"
                    htmlFor="community-post-body"
                    required
                    validateStatus={errors.body ? 'error' : undefined}
                    help={errors.body}
                >
                    <Input.TextArea
                        id="community-post-body"
                        ref={bodyInputRef}
                        autoSize={{
                            minRows: 3,
                            maxRows: 8,
                        }}
                        value={data.body}
                        maxLength={2000}
                        showCount
                        placeholder="What are you reading, or what book would you recommend?"
                        onChange={(event) => {
                            setData('body', event.target.value);
                            clearErrors('body');
                        }}
                    />
                </Form.Item>

                {(showImagePicker || fileList.length > 0) && (
                    <div className="mt-3">
                        <Typography.Text strong className="text-xs">
                            Photos (optional)
                        </Typography.Text>
                        <Typography.Paragraph
                            className="!mb-2 !text-xs"
                            type="secondary"
                        >
                            Up to 4 JPEG, PNG, or WebP images, 5 MB each.
                        </Typography.Paragraph>
                        <Upload
                            accept="image/jpeg,image/png,image/webp"
                            beforeUpload={() => false}
                            fileList={fileList}
                            listType="picture-card"
                            maxCount={4}
                            multiple
                            onChange={({ fileList: nextFileList }) => {
                                setFileList(nextFileList);
                                clearImageErrors();
                            }}
                            onPreview={handlePreview}
                        >
                            {fileList.length < 4 && '+ Add'}
                        </Upload>

                        {imageError && (
                            <Typography.Text type="danger">
                                {imageError}
                            </Typography.Text>
                        )}
                    </div>
                )}

                {showBookPicker && (
                    <Form.Item
                        className="!mb-3 mt-3"
                        label="Attached book (optional)"
                        htmlFor="community-post-book"
                        validateStatus={errors.book_id ? 'error' : undefined}
                        help={errors.book_id}
                    >
                        <Select
                            id="community-post-book"
                            className="w-full"
                            value={data.book_id ?? undefined}
                            options={bookOptions}
                            placeholder="Search a title from the school catalogue"
                            allowClear
                            showSearch={{ optionFilterProp: 'label' }}
                            onChange={(value) => {
                                setData('book_id', value ?? null);
                                clearErrors('book_id');
                            }}
                        />
                    </Form.Item>
                )}

                {previewImage && (
                    <Image
                        alt="Selected image preview"
                        preview={{
                            open: previewOpen,
                            onOpenChange: (open) => {
                                setPreviewOpen(open);

                                if (!open) {
                                    setPreviewImage('');
                                }
                            },
                        }}
                        src={previewImage}
                        styles={{
                            root: {
                                display: 'none',
                            },
                        }}
                    />
                )}

                <div className="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--rm-border)] pt-3">
                    <div className="flex flex-wrap items-center gap-1.5">
                        <Button
                            size="small"
                            type={showBookPicker ? 'default' : 'text'}
                            icon={<BookOutlined aria-hidden="true" />}
                            aria-expanded={showBookPicker}
                            onClick={() =>
                                setShowBookPicker((current) => !current)
                            }
                        >
                            Attach book
                        </Button>

                        <Button
                            size="small"
                            type={showImagePicker ? 'default' : 'text'}
                            icon={<PictureOutlined aria-hidden="true" />}
                            aria-expanded={showImagePicker}
                            onClick={() =>
                                setShowImagePicker((current) => !current)
                            }
                        >
                            Add photos
                        </Button>

                        {selectedBook && !showBookPicker && (
                            <Tag
                                closable
                                className="!m-0"
                                onClose={() => {
                                    setData('book_id', null);
                                    clearErrors('book_id');
                                }}
                            >
                                {selectedBook.label}
                            </Tag>
                        )}
                    </div>

                    <div className="flex items-center gap-2">
                        <Button
                            type="text"
                            disabled={submitting}
                            onClick={minimizeComposer}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="primary"
                            htmlType="submit"
                            loading={submitting}
                            disabled={!data.body.trim()}
                        >
                            Publish note
                        </Button>
                    </div>
                </div>
            </Form>
        </div>
    );
}
