import { usePoll } from '@inertiajs/react';
import { useEffect } from 'react';

/** Teile der Seite alle drei Sekunden nachladen, solange im Hintergrund etwas läuft. */
export function usePollWhile(running: boolean, only: string[]): void {
    const poll = usePoll(3000, { only }, { autoStart: false });

    useEffect(() => {
        if (running) {
            poll.start();
        }

        return () => poll.stop();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [running]);
}
