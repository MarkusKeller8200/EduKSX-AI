import { useEffect, useState } from 'react';

const read = (): string =>
    document.title === 'EduKSX-AI'
        ? ''
        : document.title.replace(/ – EduKSX-AI$/, '').trim();

/** Titel der Seite aus `<Head title>`. */
export function usePageTitle(): string {
    const [title, setTitle] = useState('');

    useEffect(() => {
        const update = (): void => setTitle(read());
        update();
        const observer = new MutationObserver(update);
        observer.observe(document.head, {
            childList: true,
            subtree: true,
            characterData: true,
        });

        return () => observer.disconnect();
    }, []);

    return title;
}
