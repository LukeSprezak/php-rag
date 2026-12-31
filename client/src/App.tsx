import { useEffect, useState } from 'react';
import { Toaster } from 'react-hot-toast';
import { AuthProvider, useAuth } from './contexts/AuthContext';
import ChatView from './features/ChatView';
import DocumentsPanel from './features/DocumentsPanel';
import LoginScreen from './features/LoginScreen';

const AppContent = () => {
  const { user, logout } = useAuth();
  const [darkMode, setDarkMode] = useState(() => localStorage.getItem('darkMode') === 'true');

  useEffect(() => {
    document.documentElement.classList.toggle('dark', darkMode);
    localStorage.setItem('darkMode', String(darkMode));
  }, [darkMode]);

  return (
    <div className="h-dvh flex flex-col bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 font-sans">
      <header className="flex justify-between items-center gap-4 p-4 bg-slate-800 dark:bg-black text-white shadow-md">
        <h1 className="text-xl font-bold">Czat z dokumentami</h1>
        <div className="flex items-center gap-4 text-sm">
          {user && <span className="hidden sm:inline text-gray-300">{user.email}</span>}
          <button onClick={() => setDarkMode(!darkMode)} className="hover:underline">
            {darkMode ? 'Jasny motyw' : 'Ciemny motyw'}
          </button>
          {user && (
            <button onClick={logout} className="hover:underline">
              Wyloguj
            </button>
          )}
        </div>
      </header>
      {user && (
        <main className="flex-1 min-h-0 flex flex-col md:flex-row gap-6 p-4 md:px-8">
          <DocumentsPanel />
          <ChatView />
        </main>
      )}
      {user === null && <LoginScreen />}
      <Toaster position="bottom-right" />
    </div>
  );
};

const App = () => (
  <AuthProvider>
    <AppContent />
  </AuthProvider>
);

export default App;
