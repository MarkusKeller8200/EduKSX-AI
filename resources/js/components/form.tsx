import {
    ErrorSummary,
    Field,
    FormActions,
    Input,
    MultiSelect,
    NativeSelect,
    RadioGroup,
    Textarea,
    useUnsavedChanges,
} from '@eduksx/ui';
import { useState } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import { LEVEL_HINT, LEVEL_OPTIONS, SCOPE_LABEL } from '@/lib/labels';
import type { Level, Option, Scope } from '@/types/shared';

/** Was die Formulare von `useForm` (Inertia) brauchen. */
type FormState = {
    errors: Partial<Record<string, string>>;
    isDirty: boolean;
    processing: boolean;
    hasErrors: boolean;
};

/** Formular mit Fehlerübersicht oben, Knöpfen unten und Warnung bei ungespeicherten Änderungen. */
export function EditForm({
    form,
    onSubmit,
    saveLabel = 'Speichern',
    onCancel,
    children,
}: {
    form: FormState;
    onSubmit: () => void;
    saveLabel?: string;
    onCancel?: () => void;
    children: ReactNode;
}) {
    const [attempt, setAttempt] = useState(0);
    useUnsavedChanges(form.isDirty && !form.processing);

    return (
        <form
            noValidate
            className="flex flex-col gap-6"
            onSubmit={(event) => {
                event.preventDefault();
                setAttempt((count) => count + 1);
                onSubmit();
            }}
        >
            <ErrorSummary
                attempt={attempt}
                errors={Object.entries(form.errors).map(([field, message]) => ({
                    field: field.split('.')[0],
                    message,
                }))}
            />
            {children}
            <FormActions
                dirty={form.isDirty}
                saving={form.processing}
                saveLabel={saveLabel}
                onCancel={onCancel}
            />
        </form>
    );
}

type TextProps = {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    hint?: ReactNode;
    required?: boolean;
    disabled?: boolean;
};

export function TextField({
    id,
    label,
    value,
    onChange,
    error,
    hint,
    required,
    disabled,
    ...rest
}: TextProps & {
    type?: string;
    maxLength?: number;
    placeholder?: string;
    autoComplete?: string;
    inputMode?: 'numeric' | 'email' | 'url' | 'text';
    min?: number;
    max?: number;
}) {
    return (
        <Field
            id={id}
            label={label}
            hint={hint}
            error={error}
            required={required}
            disabled={disabled}
        >
            <Input
                name={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                {...rest}
            />
        </Field>
    );
}

export function TextAreaField({
    id,
    label,
    value,
    onChange,
    error,
    hint,
    required,
    rows = 4,
    maxLength,
}: TextProps & { rows?: number; maxLength?: number }) {
    return (
        <Field
            id={id}
            label={label}
            hint={hint}
            error={error}
            required={required}
        >
            <Textarea
                name={id}
                rows={rows}
                maxLength={maxLength}
                value={value}
                onChange={(event) => onChange(event.target.value)}
            />
        </Field>
    );
}

type SelectOption = { value: string; label: string; disabled?: boolean };

const toOption = (option: SelectOption) => (
    <option key={option.value} value={option.value} disabled={option.disabled}>
        {option.label}
    </option>
);

export function SelectField({
    id,
    label,
    value,
    onChange,
    error,
    hint,
    required,
    disabled,
    options,
    groups = [],
    empty,
}: TextProps & {
    options: SelectOption[];
    groups?: { label: string; options: SelectOption[] }[];
    empty?: string;
}) {
    return (
        <Field
            id={id}
            label={label}
            hint={hint}
            error={error}
            required={required}
            disabled={disabled}
        >
            <NativeSelect
                name={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
            >
                {empty !== undefined ? <option value="">{empty}</option> : null}
                {options.map(toOption)}
                {groups.map((group) => (
                    <optgroup key={group.label} label={group.label}>
                        {group.options.map(toOption)}
                    </optgroup>
                ))}
            </NativeSelect>
        </Field>
    );
}

export function LevelField({
    value,
    onChange,
    error,
    id = 'protection_level',
    label = 'Schutzstufe',
    hint,
}: {
    value: Level;
    onChange: (value: Level) => void;
    error?: string;
    id?: string;
    label?: string;
    hint?: ReactNode;
}) {
    return (
        <SelectField
            id={id}
            label={label}
            value={value}
            onChange={(next) => onChange(next as Level)}
            error={error}
            hint={hint ?? LEVEL_HINT[value]}
            options={LEVEL_OPTIONS}
            required
        />
    );
}

/** Freigabe «Nur ich», «Gruppen», «Ganze Organisation». */
export function SharingFields({
    scope,
    groupIds,
    groups,
    mayShare,
    onScope,
    onGroups,
    errors,
}: {
    scope: Scope;
    groupIds: string[];
    groups: Option[];
    mayShare: boolean;
    onScope: (scope: Scope) => void;
    onGroups: (ids: string[]) => void;
    errors: Partial<Record<string, string>>;
}) {
    return (
        <div id="sharing_scope" className="flex flex-col gap-4">
            <RadioGroup
                legend="Wer sieht das?"
                name="sharing_scope"
                value={scope}
                onChange={(value) => onScope(value as Scope)}
                error={errors.sharing_scope}
                hint={
                    mayShare
                        ? undefined
                        : 'Zum Freigeben fehlt Ihrer Rolle das Recht.'
                }
                options={(Object.keys(SCOPE_LABEL) as Scope[]).map((value) => ({
                    value,
                    label: SCOPE_LABEL[value],
                    disabled:
                        value !== 'private' && !mayShare && value !== scope,
                }))}
            />
            {scope === 'groups' && mayShare ? (
                <div id="group_ids" className="flex flex-col gap-2">
                    <PickMany
                        label="Gruppen"
                        options={toOptions(groups)}
                        value={groupIds}
                        onChange={onGroups}
                        placeholder="Gruppe suchen"
                    />
                    {errors.group_ids ? (
                        <p className="text-sm text-destructive">
                            {errors.group_ids}
                        </p>
                    ) : null}
                </div>
            ) : null}
        </div>
    );
}

export const toOptions = (items: Option[]) =>
    items.map((item) => ({ value: item.id, label: item.name }));

/** `MultiSelect` mit sichtbarer Beschriftung; der Baustein selbst nennt den Namen nur Bildschirmlesern. */
export function PickMany(props: ComponentProps<typeof MultiSelect>) {
    return (
        <div className="flex flex-col gap-2">
            <span aria-hidden className="text-sm font-medium">
                {props.label}
            </span>
            <MultiSelect {...props} />
        </div>
    );
}
