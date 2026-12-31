import { type ChangeEvent, useCallback, useEffect, useState } from 'react';
import toast from 'react-hot-toast';
import { confirmDelete } from '../components/confirmDelete';
import { ReindexIcon, TrashIcon } from '../components/icons';
import { useAuth } from '../contexts/AuthContext';
import { api, type DocumentInfo, type DocumentStatus } from '../core/api';

const STATUSES: Record<DocumentStatus, string> = {
  uploaded: 'W kolejce',
  processing: 'Przetwarzanie…',
  ready: 'Gotowy',
  failed: 'Błąd',
};

const STATUS_COLORS: Record<DocumentStatus, string> = {
  uploaded: 'text-gray-500 dark:text-gray-400',
  processing: 'text-gray-500 dark:text-gray-400',
  ready: 'text-green-700 dark:text-green-400',
  failed: 'text-red-600 dark:text-red-400',
};

const DocumentsPanel = () => {
  const { user } = useAuth();
  const [documents, setDocuments] = useState<DocumentInfo[]>([]);
  const [uploading, setUploading] = useState(false);
  const isEditor = user?.role === 'ROLE_EDITOR';
  const isIndexing = documents.some(({ status }) => status === 'uploaded' || status === 'processing');

  const refresh = useCallback(async () => {
    try {
      setDocuments(await api.listDocuments());
    } catch (failure) {
      toast.error((failure as Error).message, { id: 'documents' });
    }
  }, []);

  useEffect(() => {
    refresh();
  }, [refresh]);

  useEffect(() => {
    if (!isIndexing) return;

    const timer = setInterval(refresh, 2000);

    return () => clearInterval(timer);
  }, [isIndexing, refresh]);

  const run = async (action: () => Promise<void>) => {
    try {
      await action();
    } catch (failure) {
      toast.error((failure as Error).message);
    }
    await refresh();
  };

  const upload = async ({ target }: ChangeEvent<HTMLInputElement>) => {
    const [file] = target.files!;
    if (!file) return;

    setUploading(true);
    await run(() => api.uploadDocument(file));
    setUploading(false);
    target.value = '';
  };

  return (
    <aside className="md:w-72 flex flex-col max-h-[35vh] md:max-h-none md:border-r border-gray-200 dark:border-gray-700 md:pr-4">
      <h2 className="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">Dokumenty</h2>
      {isEditor && (
        <label className="mb-4 p-2 bg-blue-600 hover:bg-blue-700 text-white text-center rounded-lg text-sm font-medium transition-colors cursor-pointer focus-within:ring-2 focus-within:ring-blue-400 has-[:disabled]:opacity-60">
          {uploading ? 'Wgrywanie…' : '+ Wgraj PDF'}
          <input type="file" accept="application/pdf" onChange={upload} disabled={uploading} className="sr-only" />
        </label>
      )}
      <ul className="flex-1 overflow-y-auto divide-y divide-gray-200 dark:divide-gray-700">
        {documents.map((document) => (
          <li key={document.id} className="flex items-start gap-2 py-2 text-sm">
            <div className="flex-1 min-w-0 break-words">
              {document.filename}
              <span className={`block text-xs ${STATUS_COLORS[document.status]}`}>
                {document.failureReason ?? STATUSES[document.status]}
              </span>
            </div>
            {isEditor && (
              <>
                <button
                  onClick={() => run(() => api.reindexDocument(document.id))}
                  aria-label={`Zindeksuj ponownie ${document.filename}`}
                  title="Zindeksuj ponownie"
                  className="p-1 text-gray-500 dark:text-gray-400 hover:text-blue-600"
                >
                  <ReindexIcon className="h-4 w-4" />
                </button>
                <button
                  onClick={() =>
                    confirmDelete(`Usunąć ${document.filename}?`, () => run(() => api.deleteDocument(document.id)))
                  }
                  aria-label={`Usuń ${document.filename}`}
                  title="Usuń"
                  className="p-1 text-gray-500 dark:text-gray-400 hover:text-red-600"
                >
                  <TrashIcon className="h-4 w-4" />
                </button>
              </>
            )}
          </li>
        ))}
      </ul>
    </aside>
  );
};

export default DocumentsPanel;
