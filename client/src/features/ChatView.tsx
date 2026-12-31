import { type FormEvent, useEffect, useRef, useState } from 'react';
import { AssistantRobotIcon } from '../components/icons';
import { api, type Source, uuidV7 } from '../core/api';

interface Message {
  question: string;
  answer: string;
  sources: Source[];
  error?: string;
}

const sourceNames = (sources: Source[]): string =>
  [...new Set(sources.map(({ filename, page }) => `${filename}, s. ${page}`))].join(' · ');

const ChatView = () => {
  const [chatId, setChatId] = useState(uuidV7);
  const [messages, setMessages] = useState<Message[]>([]);
  const [question, setQuestion] = useState('');
  const [loading, setLoading] = useState(false);
  const end = useRef<HTMLDivElement>(null);

  useEffect(() => {
    end.current?.scrollIntoView({ block: 'end' });
  }, [messages]);

  const updateLast = (change: (message: Message) => Partial<Message>) =>
    setMessages((previous) => previous.map((message, index) =>
      index === previous.length - 1 ? { ...message, ...change(message) } : message));

  const ask = async (event: FormEvent) => {
    event.preventDefault();
    setMessages((previous) => [...previous, { question, answer: '', sources: [] }]);
    setQuestion('');
    setLoading(true);

    try {
      let finished = false;

      for await (const { type, data } of await api.ask(chatId, question)) {
        if (type === 'sources') updateLast(() => ({ sources: data }));
        if (type === 'delta') updateLast(({ answer }) => ({ answer: answer + data.text }));
        if (type === 'error') throw new Error(data.message);
        if (type === 'done') finished = true;
      }

      if (!finished) throw new Error('Połączenie zostało przerwane.');
    } catch (failure) {
      const error = failure instanceof TypeError ? 'Brak połączenia z serwerem.' : (failure as Error).message;
      updateLast(() => ({ error }));
    } finally {
      setLoading(false);
    }
  };

  const startNewChat = () => {
    setChatId(uuidV7());
    setMessages([]);
  };

  return (
    <section className="flex-1 flex flex-col min-h-0 min-w-0">
      <div className="flex justify-between items-center mb-4">
        <h2 className="text-xl font-semibold">Czat</h2>
        <button
          onClick={startNewChat}
          disabled={loading || messages.length === 0}
          className="text-sm text-blue-600 dark:text-blue-400 hover:underline disabled:opacity-50 disabled:no-underline"
        >
          Nowa rozmowa
        </button>
      </div>
      <div
        aria-live="polite"
        className="flex-1 overflow-y-auto mb-4 p-4 border border-gray-300 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-800"
      >
        {messages.length === 0 && (
          <p className="flex items-center justify-center h-full text-gray-500 dark:text-gray-400">
            Zadaj pytanie o dokumenty.
          </p>
        )}
        {messages.map((message, index) => (
          <article key={index} className="mb-6 text-sm">
            <p className="w-fit max-w-[80%] ml-auto mb-3 px-4 py-2 rounded-2xl rounded-tr-none bg-blue-600 text-white whitespace-pre-wrap break-words">
              {message.question}
            </p>
            <div className="flex items-start gap-2">
              <AssistantRobotIcon className="w-6 h-6 mt-1 flex-shrink-0 text-blue-600 dark:text-blue-400" />
              <div className="max-w-[80%] min-w-0 px-4 py-2 rounded-2xl rounded-tl-none bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 break-words">
                {message.answer && <p className="whitespace-pre-wrap">{message.answer}</p>}
                {message.error && <p className="text-red-600 dark:text-red-400">{message.error}</p>}
                {!message.answer && !message.error && <p className="animate-pulse">Szukam odpowiedzi…</p>}
                {message.sources.length > 0 && (
                  <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                    Przeszukane fragmenty: {sourceNames(message.sources)}
                  </p>
                )}
              </div>
            </div>
          </article>
        ))}
        <div ref={end} />
      </div>
      <form onSubmit={ask} className="flex gap-2">
        <input
          value={question}
          onChange={(event) => setQuestion(event.target.value)}
          maxLength={1000}
          pattern=".*\S.*"
          title="Wpisz pytanie"
          required
          aria-label="Pytanie"
          placeholder="Zadaj pytanie o dokumenty"
          autoComplete="off"
          className="flex-1 min-w-0 p-3 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 focus:ring-2 focus:ring-blue-500 outline-none"
        />
        <button
          disabled={loading}
          className="px-6 py-3 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-medium rounded-lg transition-colors"
        >
          Zapytaj
        </button>
      </form>
    </section>
  );
};

export default ChatView;
