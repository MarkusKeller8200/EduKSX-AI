import { router, useForm } from '@inertiajs/react';
import { Card, CardContent, FieldGroup } from '@eduksx/ui';
import {
    EditForm,
    LevelField,
    SharingFields,
    TextAreaField,
    TextField,
} from '@/components/form';
import Page from '@/components/page';
import type { Level, Option, Scope } from '@/types/shared';

type Collection = {
    id: string;
    name: string;
    description: string | null;
    protection_level: Level;
    sharing_scope: Scope;
    group_ids: string[];
    lock_version: number;
};

export default function EditCollection({
    collection,
    groups,
    mayShare,
}: {
    collection: Collection | null;
    groups: Option[];
    mayShare: boolean;
}) {
    const form = useForm({
        name: collection?.name ?? '',
        description: collection?.description ?? '',
        protection_level: collection?.protection_level ?? ('internal' as Level),
        sharing_scope: collection?.sharing_scope ?? ('private' as Scope),
        group_ids: collection?.group_ids ?? [],
        lock_version: collection?.lock_version ?? 1,
    });
    const { data, setData, errors } = form;

    return (
        <Page title={collection ? collection.name : 'Neue Sammlung'}>
            <EditForm
                form={form}
                onSubmit={() =>
                    collection
                        ? form.put(`/wissen/${collection.id}`)
                        : form.post('/wissen')
                }
                onCancel={() =>
                    router.visit(
                        collection ? `/wissen/${collection.id}` : '/wissen',
                    )
                }
            >
                <Card>
                    <CardContent className="flex flex-col gap-8 pt-6">
                        <FieldGroup title="Angaben">
                            <TextField
                                id="name"
                                label="Name"
                                value={data.name}
                                onChange={(value) => setData('name', value)}
                                error={errors.name}
                                maxLength={150}
                                required
                            />
                            <TextAreaField
                                id="description"
                                label="Beschreibung"
                                value={data.description}
                                onChange={(value) =>
                                    setData('description', value)
                                }
                                error={errors.description}
                                maxLength={500}
                            />
                            <LevelField
                                value={data.protection_level}
                                onChange={(value) =>
                                    setData('protection_level', value)
                                }
                                error={errors.protection_level}
                                hint="Massgebend ist das heikelste Dokument der Sammlung."
                            />
                        </FieldGroup>
                        <FieldGroup title="Freigabe">
                            <SharingFields
                                scope={data.sharing_scope}
                                groupIds={data.group_ids}
                                groups={groups}
                                mayShare={mayShare}
                                onScope={(value) =>
                                    setData('sharing_scope', value)
                                }
                                onGroups={(value) =>
                                    setData('group_ids', value)
                                }
                                errors={errors}
                            />
                        </FieldGroup>
                    </CardContent>
                </Card>
            </EditForm>
        </Page>
    );
}
