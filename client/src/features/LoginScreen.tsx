import { useActionState } from 'react';
import { useAuth } from '../contexts/AuthContext';

const inputClass =
  'w-full px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500';

const LoginScreen = () => {
  const { login } = useAuth();
  const [error, submit, submitting] = useActionState(async (_previous: string | null, form: FormData) => {
    try {
      await login(form.get('email') as string, form.get('password') as string);

      return null;
    } catch (failure) {
      return (failure as Error).message;
    }
  }, null);

  return (
    <main className="flex items-center justify-center min-h-[70vh] px-4">
      <form
        action={submit}
        className="w-full max-w-md space-y-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg p-8"
      >
        <h2 className="text-2xl font-bold">Zaloguj się</h2>
        <label className="block text-sm font-medium space-y-1">
          <span>E-mail</span>
          <input name="email" type="email" autoComplete="username" required className={inputClass} />
        </label>
        <label className="block text-sm font-medium space-y-1">
          <span>Hasło</span>
          <input name="password" type="password" autoComplete="current-password" required className={inputClass} />
        </label>
        {error && (
          <p role="alert" className="text-sm text-red-600 dark:text-red-400">
            {error}
          </p>
        )}
        <button
          disabled={submitting}
          className="w-full py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition-colors disabled:opacity-60"
        >
          {submitting ? 'Logowanie…' : 'Zaloguj'}
        </button>
      </form>
    </main>
  );
};

export default LoginScreen;
