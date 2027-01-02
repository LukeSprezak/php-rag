export type DocumentStatus = 'uploaded' | 'processing' | 'ready' | 'failed';

export interface DocumentInfo {
  id: string;
  filename: string;
  status: DocumentStatus;
  failureReason: string | null;
  uploadedAt: string;
}

export interface CurrentUser {
  email: string;
  role: 'ROLE_READER' | 'ROLE_EDITOR';
}

export interface Source {
  document_id: string;
  filename: string;
  page: number;
}

export type AnswerEvent =
  | { type: 'sources'; data: Source[] }
  | { type: 'delta'; data: { text: string } }
  | { type: 'error'; data: { message: string } }
  | { type: 'done'; data: [] };

let onUnauthorized: () => void = () => {};

export const setUnauthorizedHandler = (handler: () => void): void => {
  onUnauthorized = handler;
};

const errorMessage = async (response: Response): Promise<string> => {
  if (response.status === 401) return 'Zaloguj się, aby kontynuować.';
  if (response.status === 403) return 'Nie masz uprawnień do zmiany dokumentów.';
  if (response.status === 413) return 'Plik jest za duży (limit 50 MB).';
  if (response.status === 429) return 'Za dużo pytań. Poczekaj chwilę i spróbuj ponownie.';
  if (response.status >= 500) return 'Błąd serwera, spróbuj ponownie później.';

  return (await response.json()).detail;
};

const request = async (url: string, options: RequestInit = {}): Promise<Response> => {
  const response = await fetch(url, { ...options, headers: { Accept: 'application/json', ...options.headers } });

  if (response.status === 401) onUnauthorized();
  if (!response.ok) throw new Error(await errorMessage(response));

  return response;
};

const postJson = (url: string, body: unknown): Promise<Response> =>
  request(url, {
    method: 'POST',
    // X-Requested-With: without it the Symfony profiler adds its own events to the answer stream, and their data is not JSON.
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify(body),
  });

/** Reads server-sent events. EventSource cannot be used, because it sends only GET requests. */
export async function* readEvents(body: ReadableStream<Uint8Array>): AsyncGenerator<AnswerEvent> {
  const reader = body.getReader();
  const decoder = new TextDecoder();
  let buffer = '';

  for (let part = await reader.read(); !part.done; part = await reader.read()) {
    const blocks = (buffer + decoder.decode(part.value, { stream: true })).split('\n\n');
    buffer = blocks.pop()!;

    for (const block of blocks) {
      const [, type] = block.match(/^event: ?(.*)$/m)!;
      const [, data] = block.match(/^data: ?(.*)$/m)!;

      yield { type, data: JSON.parse(data) } as AnswerEvent;
    }
  }
}

/** crypto.randomUUID() returns v4, but the endpoint accepts only v7. */
export const uuidV7 = (): string => {
  const time = Date.now().toString(16).padStart(12, '0');

  return `${time.slice(0, 8)}-${time.slice(8)}-7${crypto.randomUUID().slice(15)}`;
};

export const api = {
  currentUser: async (): Promise<CurrentUser> => (await request('/me')).json(),

  login: async (email: string, password: string): Promise<CurrentUser> => {
    const response = await fetch('/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ email, password }),
    });

    if (!response.ok) throw new Error('Nie udało się zalogować. Sprawdź e-mail i hasło.');

    return response.json();
  },

  logout: async (): Promise<void> => {
    await request('/logout');
  },

  listDocuments: async (): Promise<DocumentInfo[]> => (await request('/documents')).json(),

  uploadDocument: async (file: File): Promise<void> => {
    const body = new FormData();
    body.append('file', file);
    await request('/documents', { method: 'POST', body });
  },

  deleteDocument: async (id: string): Promise<void> => {
    await request(`/documents/${id}`, { method: 'DELETE' });
  },

  reindexDocument: async (id: string): Promise<void> => {
    await request(`/documents/${id}/reindex`, { method: 'POST' });
  },

  ask: async (chatId: string, question: string): Promise<AsyncGenerator<AnswerEvent>> =>
    readEvents((await postJson(`/chats/${chatId}/messages`, { question })).body!),
};
