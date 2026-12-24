import Answer from '@/components/answer';
import Page from '@/components/page';

export default function Versions({
    version,
    build,
    changelog,
}: {
    version: string;
    build: string | null;
    changelog: string;
}) {
    return (
        <Page
            title="Versionen"
            description={`Version ${version}${build ? `, Build ${build}` : ''}`}
        >
            {changelog ? (
                <Answer
                    source={changelog}
                    idPrefix="version"
                    titles={[]}
                    headingOffset={1}
                />
            ) : (
                <p>Noch keine Einträge.</p>
            )}
        </Page>
    );
}
