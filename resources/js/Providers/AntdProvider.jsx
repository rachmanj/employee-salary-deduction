import { createContext, useContext, useEffect, useMemo, useState } from 'react';
import { App, ConfigProvider, theme } from 'antd';

const ThemeContext = createContext(null);

export function useThemeMode() {
    const ctx = useContext(ThemeContext);
    if (!ctx) {
        throw new Error('useThemeMode must be used within AntdProvider');
    }
    return ctx;
}

export default function AntdProvider({ children }) {
    const [isDark, setIsDark] = useState(() => {
        const saved = localStorage.getItem('theme');
        return saved ? saved === 'dark' : true;
    });

    useEffect(() => {
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    }, [isDark]);

    const themeConfig = useMemo(
        () => ({
            algorithm: isDark ? theme.darkAlgorithm : theme.defaultAlgorithm,
            token: {
                colorPrimary: '#1677ff',
                borderRadius: 6,
            },
        }),
        [isDark],
    );

    const toggleTheme = () => setIsDark((prev) => !prev);

    return (
        <ConfigProvider theme={themeConfig}>
            <App>
                <ThemeContext.Provider value={{ isDark, toggleTheme }}>
                    {children}
                </ThemeContext.Provider>
            </App>
        </ConfigProvider>
    );
}
