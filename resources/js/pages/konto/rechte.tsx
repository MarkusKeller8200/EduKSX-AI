import { Alert } from '@eduksx/ui';
import { RightsOverview } from '@eduksx/ui/experimental';
import type { RightsOverviewData } from '@eduksx/ui/experimental';
import Page from '@/components/page';

/** Eigene Rolle mit ihren Rechten und die übrigen Rollen des Moduls (Architektur RO29). */
export default function MyRights({
    rights,
    restricted,
}: {
    rights: RightsOverviewData;
    restricted: boolean;
}) {
    return (
        <Page
            title="Meine Rollen und Rechte"
            description="Was Sie in EduKSX-AI tun dürfen und wer Rollen vergibt"
        >
            {restricted ? (
                <Alert
                    variant="info"
                    title="Bearbeitung Ihres Kontos eingeschränkt"
                >
                    Zurzeit können Sie nur lesen und herunterladen. Die Rechte
                    Ihrer Rolle gelten wieder, sobald die Einschränkung
                    aufgehoben ist.
                </Alert>
            ) : null}
            <RightsOverview data={rights} />
        </Page>
    );
}
