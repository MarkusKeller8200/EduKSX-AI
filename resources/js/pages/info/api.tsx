import { ApiEndpoint, Prose } from '@eduksx/ui';
import type { ApiParameter } from '@eduksx/ui';
import Page from '@/components/page';

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
type Schema = {
    $ref?: string;
    type?: string | string[];
    format?: string;
    description?: string;
    enum?: (string | null)[];
    items?: Schema;
    properties?: Record<string, Schema>;
    required?: string[];
};
type Operation = {
    summary: string;
    description?: string;
    tags: string[];
    'x-eduksx-ability'?: string;
    parameters?: {
        name: string;
        in: 'path' | 'query' | 'header';
        required?: boolean;
        description?: string;
        schema?: Schema;
    }[];
    requestBody?: { content: Record<string, { schema: Schema }> };
    responses: Record<string, { description: string }>;
};
type Spec = {
    info: { title: string; version: string; description: string };
    servers: { url: string }[];
    paths: Record<string, Record<string, Operation>>;
    components: { schemas: Record<string, Schema> };
};

const typeOf = (schema: Schema | undefined): string => {
    if (!schema) {
        return 'string';
    }
    if (schema.$ref) {
        return schema.$ref.split('/').pop() ?? 'object';
    }
    if (schema.enum) {
        return schema.enum.filter((value) => value !== null).join(' | ');
    }
    const type = Array.isArray(schema.type)
        ? schema.type.join(' | ')
        : (schema.type ?? 'object');
    if (type === 'array') {
        return `${typeOf(schema.items)}[]`;
    }

    return schema.format ? `${type} (${schema.format})` : type;
};

export default function ApiDocs({ spec }: { spec: Spec }) {
    const base = spec.servers[0]?.url ?? '';
    const groups = new Map<
        string,
        { method: Method; path: string; operation: Operation }[]
    >();
    for (const [path, methods] of Object.entries(spec.paths)) {
        for (const [method, operation] of Object.entries(methods)) {
            const tag = operation.tags[0];
            groups.set(tag, [
                ...(groups.get(tag) ?? []),
                {
                    method: method.toUpperCase() as Method,
                    path: base + path,
                    operation,
                },
            ]);
        }
    }
    const body = (operation: Operation): ApiParameter[] =>
        Object.values(operation.requestBody?.content ?? {}).flatMap(
            ({ schema }) => {
                const target = schema.$ref
                    ? spec.components.schemas[
                          schema.$ref.split('/').pop() ?? ''
                      ]
                    : schema;

                return Object.entries(target?.properties ?? {}).map(
                    ([name, property]) => ({
                        name,
                        in: 'body' as const,
                        type: typeOf(property),
                        required: target.required?.includes(name),
                        description: property.description,
                    }),
                );
            },
        );

    return (
        <Page title="API" description={`Version ${spec.info.version}`}>
            <Prose>
                <p>
                    Schnittstelle der Weboberfläche. Sie braucht eine Anmeldung
                    im Browser. Unter <code>/me</code> stehen nur eigene Daten;
                    fremde Unterhaltungen liefert die API niemandem. Schreibende
                    Aufrufe brauchen den Kopf <code>X-XSRF-TOKEN</code>. Alles
                    Weitere steht in der{' '}
                    <a href="/openapi/ai-v1.json">OpenAPI-Datei</a>.
                </p>
            </Prose>
            <h2 className="sr-only">Aufrufe</h2>
            {[...groups].map(([tag, operations]) => (
                <section key={tag} className="flex flex-col gap-3">
                    <h3 className="text-lg font-semibold">{tag}</h3>
                    {operations.map(({ method, path, operation }) => (
                        <ApiEndpoint
                            key={method + path}
                            method={method}
                            path={path}
                            summary={operation.summary}
                            description={
                                operation.description !== operation.summary
                                    ? operation.description
                                    : undefined
                            }
                            permission={operation['x-eduksx-ability']}
                            parameters={[
                                ...(operation.parameters ?? []).map(
                                    (parameter) => ({
                                        name: parameter.name,
                                        in: parameter.in,
                                        type: typeOf(parameter.schema),
                                        required: parameter.required,
                                        description: parameter.description,
                                    }),
                                ),
                                ...body(operation),
                            ]}
                        />
                    ))}
                </section>
            ))}
        </Page>
    );
}
