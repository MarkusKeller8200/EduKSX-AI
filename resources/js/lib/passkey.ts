/** Passkey im Browser (WebAuthn Level 3): Optionen und Antworten als JSON, ohne eigene Umwandlung. */
export const passkeysSupported = (): boolean =>
    typeof PublicKeyCredential !== 'undefined' &&
    'parseCreationOptionsFromJSON' in PublicKeyCredential;

export async function createPasskey(options: unknown): Promise<string> {
    const credential = (await navigator.credentials.create({
        publicKey: PublicKeyCredential.parseCreationOptionsFromJSON(
            options as PublicKeyCredentialCreationOptionsJSON,
        ),
    })) as PublicKeyCredential;

    return JSON.stringify(credential.toJSON());
}

export async function readPasskey(options: unknown): Promise<string> {
    const credential = (await navigator.credentials.get({
        publicKey: PublicKeyCredential.parseRequestOptionsFromJSON(
            options as PublicKeyCredentialRequestOptionsJSON,
        ),
    })) as PublicKeyCredential;

    return JSON.stringify(credential.toJSON());
}

/** Meldung, wenn der Browser abbricht; Abbrechen durch die Person ist kein Fehler. */
export function passkeyMessage(error: unknown): string | null {
    if (error instanceof DOMException) {
        return error.name === 'NotAllowedError' || error.name === 'AbortError'
            ? null
            : error.name === 'InvalidStateError'
              ? 'Auf diesem Gerät ist schon ein Passkey für dieses Konto eingerichtet.'
              : 'Der Browser konnte den Passkey nicht verwenden.';
    }

    return error instanceof Error
        ? error.message
        : 'Das hat nicht geklappt. Bitte nochmals versuchen.';
}
