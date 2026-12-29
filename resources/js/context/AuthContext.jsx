import { createContext, useContext, useEffect, useState } from 'react';
import { getBootstrap } from '../api/catalogApi';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(true);
    useEffect(() => {
        const controller = new AbortController();
        getBootstrap(controller.signal)
            .then((result) => setUser(result.user))
            .catch((error) => { if (error.code !== 'ERR_CANCELED') setUser(null); })
            .finally(() => { if (!controller.signal.aborted) setLoading(false); });
        return () => controller.abort();
    }, []);
    return <AuthContext.Provider value={{ user, loading }}>{children}</AuthContext.Provider>;
}

export const useAuth = () => useContext(AuthContext);
