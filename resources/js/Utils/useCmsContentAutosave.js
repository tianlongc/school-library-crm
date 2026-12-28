import { useCallback, useEffect, useRef, useState } from 'react';

import { jsonRequest } from './jsonRequest';
import { getCmsSaveStatus } from './cmsSaveStatus';

export function useCmsContentAutosave({ content, initialVersion, delay = 900, enabled = true, paused = false }) {
    const contentRef = useRef(content);
    const lastSavedRef = useRef(JSON.stringify(content));
    const lastQueuedRef = useRef(lastSavedRef.current);
    const [progress, setProgress] = useState({
        saved: lastSavedRef.current,
        saving: null,
        error: false,
    });
    const timeoutRef = useRef(null);
    const saveQueueRef = useRef(Promise.resolve());
    const versionRef = useRef(initialVersion);
    const conflictRef = useRef(false);
    const [conflicted, setConflicted] = useState(false);
    const markConflict = useCallback(() => {
        conflictRef.current = true;
        setConflicted(true);
    }, []);

    contentRef.current = content;
    const status = getCmsSaveStatus({
        current: JSON.stringify(content),
        ...progress,
    });

    const saveNow = useCallback(() => {
        if (conflictRef.current) {
            return Promise.reject(
                new Error('The page changed elsewhere. Reload before saving.'),
            );
        }

        if (!enabled) {
            return Promise.resolve(null);
        }

        if (timeoutRef.current) {
            window.clearTimeout(timeoutRef.current);
            timeoutRef.current = null;
        }

        const serializedContent = JSON.stringify(contentRef.current);

        if (serializedContent === lastQueuedRef.current) {
            return saveQueueRef.current;
        }

        lastQueuedRef.current = serializedContent;
        setProgress((current) => ({
            ...current,
            saving: serializedContent,
            error: false,
        }));
        saveQueueRef.current = saveQueueRef.current
            .catch(() => undefined)
            .then(() => {
                if (conflictRef.current) {
                    throw new Error('Reload the page before saving again.');
                }

                return jsonRequest({
                    url: route('admin.cms.content.update'),
                    method: 'POST',
                    data: {
                        content: JSON.parse(serializedContent),
                        expected_version: versionRef.current,
                    },
                });
            })
            .then((payload) => {
                versionRef.current = payload.page.version;

                lastSavedRef.current = serializedContent;
                setProgress((current) => ({
                    saved: serializedContent,
                    saving:
                        current.saving === serializedContent
                            ? null
                            : current.saving,
                    error: false,
                }));

                return payload;
            })
            .catch((error) => {
                if (error.status === 409) {
                    markConflict();
                }
                if (lastQueuedRef.current === serializedContent) {
                    lastQueuedRef.current = lastSavedRef.current;
                }
                setProgress((current) => ({
                    ...current,
                    saving:
                        current.saving === serializedContent
                            ? null
                            : current.saving,
                    error: true,
                }));
                throw error;
            });

        return saveQueueRef.current;
    }, [enabled, markConflict]);

    useEffect(() => {
        const serializedContent = JSON.stringify(content);

        if (
            !enabled ||
            paused ||
            conflicted ||
            serializedContent === lastSavedRef.current ||
            serializedContent === lastQueuedRef.current
        ) {
            return undefined;
        }

        timeoutRef.current = window.setTimeout(() => {
            void saveNow().catch(() => undefined);
        }, delay);

        return () => {
            if (timeoutRef.current) {
                window.clearTimeout(timeoutRef.current);
                timeoutRef.current = null;
            }
        };
    }, [content, delay, enabled, paused, conflicted, progress.saved, saveNow]);

    return {
        saveNow,
        status,
        conflicted,
        markConflict,
        getVersion: () => versionRef.current,
        acceptVersion: (version) => {
            versionRef.current = version;
        },
        acceptContent: (nextContent, version) => {
            const serialized = JSON.stringify(nextContent);
            versionRef.current = version;
            contentRef.current = nextContent;
            lastSavedRef.current = serialized;
            lastQueuedRef.current = serialized;
            setProgress({ saved: serialized, saving: null, error: false });
        },
    };
}
