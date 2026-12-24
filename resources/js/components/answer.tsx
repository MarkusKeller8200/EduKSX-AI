import {
    Citation,
    CodeBlock,
    Markdown,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { memo } from 'react';
import type { ReactNode } from 'react';

type Block =
    | { kind: 'text'; text: string }
    | { kind: 'code'; language: string; text: string }
    | { kind: 'table'; head: string[]; rows: string[][] };

const cells = (line: string): string[] =>
    line
        .trim()
        .replace(/^\||\|$/g, '')
        .split(/(?<!\\)\|/)
        .map((cell) => cell.trim().replaceAll('\\|', '|'));

/** Codeblöcke und Tabellen herauslösen; den Rest stellt `Markdown` aus `@eduksx/ui` dar. */
export function splitAnswer(source: string): Block[] {
    const lines = source.replace(/\r\n?/g, '\n').split('\n');
    const blocks: Block[] = [];
    let text: string[] = [];
    const flush = (): void => {
        if (text.join('').trim() !== '') {
            blocks.push({ kind: 'text', text: text.join('\n') });
        }
        text = [];
    };
    for (let i = 0; i < lines.length; i++) {
        const fence = /^\s*(`{3,}|~{3,})\s*([\w+#.-]*)/.exec(lines[i]);
        if (fence) {
            flush();
            const code: string[] = [];
            for (
                i++;
                i < lines.length && !lines[i].trim().startsWith(fence[1]);
                i++
            ) {
                code.push(lines[i]);
            }
            blocks.push({
                kind: 'code',
                language: fence[2],
                text: code.join('\n'),
            });
        } else if (
            lines[i].includes('|') &&
            /^\s*\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*\|?\s*$/.test(
                lines[i + 1] ?? '',
            )
        ) {
            flush();
            const head = cells(lines[i]);
            const rows: string[][] = [];
            for (i += 2; i < lines.length && lines[i].includes('|'); i++) {
                rows.push(cells(lines[i]));
            }
            i--;
            blocks.push({ kind: 'table', head, rows });
        } else if (/^\s*([-*_])(\s*\1){2,}\s*$/.test(lines[i])) {
            text.push('');
        } else {
            text.push(lines[i].replace(/^#{4,6}\s/, '### '));
        }
    }
    flush();

    return blocks;
}

/** Antwort des Modells: Markdown ohne HTML, `[1]` wird zum Link auf die Quelle. */
export default memo(function Answer({
    source,
    idPrefix,
    titles,
    headingOffset = 3,
}: {
    source: string;
    idPrefix: string;
    titles: string[];
    headingOffset?: number;
}) {
    const cite = (text: string): ReactNode =>
        titles.length === 0
            ? text
            : text.split(/(\[\d{1,2}\])/).map((part, index) => {
                  const n = Number(/^\[(\d+)\]$/.exec(part)?.[1] ?? 0);

                  return n > 0 && n <= titles.length ? (
                      <Citation
                          key={index}
                          n={n}
                          idPrefix={idPrefix}
                          title={titles[n - 1]}
                      />
                  ) : (
                      part
                  );
              });

    return (
        <div className="flex min-w-0 flex-col gap-3">
            {splitAnswer(source).map((block, index) =>
                block.kind === 'text' ? (
                    <Markdown
                        key={index}
                        source={block.text}
                        headingOffset={headingOffset}
                        renderText={cite}
                    />
                ) : block.kind === 'code' ? (
                    <CodeBlock
                        key={index}
                        code={block.text}
                        language={block.language || undefined}
                    />
                ) : (
                    <Table key={index} scrollLabel="Tabelle in der Antwort">
                        <TableHeader>
                            <TableRow>
                                {block.head.map((cell, column) => (
                                    <TableHead key={column}>{cell}</TableHead>
                                ))}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {block.rows.map((row, line) => (
                                <TableRow key={line}>
                                    {row.map((cell, column) => (
                                        <TableCell key={column}>
                                            <Markdown
                                                source={cell}
                                                renderText={cite}
                                            />
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                ),
            )}
        </div>
    );
});
