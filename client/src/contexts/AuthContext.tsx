import { createContext, type ReactNode, useContext, useEffect, useState } from 'react';
import { api, type CurrentUser, setUnauthorizedHandler } from '../core/api';

interface AuthContextType {
  /** undefined until the session is checked, null when nobody is logged in */
  user: CurrentUser | null | undefined;
  login: (email: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider = ({ children }: { children: ReactNode }) => {
  const [user, setUser] = useState<CurrentUser | null>();

  useEffect(() => {
    setUnauthorizedHandler(() => setUser(null));
    api.currentUser().then(setUser, () => setUser(null));
  }, []);

  const login = async (email: string, password: string) => setUser(await api.login(email, password));

  const logout = async () => {
    await api.logout();
    setUser(null);
  };

  return <AuthContext value={{ user, login, logout }}>{children}</AuthContext>;
};

export const useAuth = (): AuthContextType => useContext(AuthContext)!;
