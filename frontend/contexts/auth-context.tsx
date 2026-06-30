"use client"

import React, { createContext, useContext, useState, useEffect } from 'react'
import { apiFetch, getProfile } from '@/lib/api'

interface User {
    id: string;
    role: string;
    first_name?: string;
    last_name?: string;
    email?: string;
    phone?: string;
    avatar_url?: string | null;
}

interface AuthContextType {
    user: User | null;
    token: string | null;
    isLoading: boolean;
    login: (credentials: any) => Promise<any>;
    register: (data: any) => Promise<any>;
    logout: () => Promise<void>;
    refreshProfile: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined)

function parseJwt(token: string) {
    try {
        const base64Url = token.split('.')[1];
        const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
        const jsonPayload = decodeURIComponent(window.atob(base64).split('').map(function(c) {
            return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
        }).join(''));

        return JSON.parse(jsonPayload);
    } catch (e) {
        return null;
    }
}

export function AuthProvider({ children }: { children: React.ReactNode }) {
    const [user, setUser] = useState<User | null>(null)
    const [token, setToken] = useState<string | null>(null)
    const [isLoading, setIsLoading] = useState(true)

    useEffect(() => {
        const storedToken = localStorage.getItem('token')
        if (storedToken) {
            setToken(storedToken)
            const payload = parseJwt(storedToken)
            if (payload) {
                const userId = payload.sub || payload.id
                setUser({
                    id: userId,
                    role: payload.role || 'user',
                    first_name: payload.first_name,
                    last_name: payload.last_name,
                    email: payload.email,
                })
                // Fetch full profile data
                getProfile(userId).then(profile => {
                    setUser(prev => prev ? {
                        ...prev,
                        phone: profile.phone,
                        avatar_url: profile.avatar_url,
                    } : prev)
                }).catch(err => {
                    console.error('Failed to fetch profile:', err)
                })
            } else {
                localStorage.removeItem('token')
                setToken(null)
            }
        }
        setIsLoading(false)
    }, [])

    const login = async (credentials: any) => {
        const res = await apiFetch('/auth/login', {
            method: 'POST',
            body: JSON.stringify(credentials)
        }, true)
        const data = await res.json()
        if (res.ok && data.data?.access_token) {
            const newToken = data.data.access_token
            setToken(newToken)
            localStorage.setItem('token', newToken)
            
            const payload = parseJwt(newToken)
            if (payload) {
                setUser({
                    id: payload.sub || payload.id,
                    role: payload.role || 'user',
                    first_name: payload.first_name,
                    last_name: payload.last_name,
                    email: payload.email,
                })
            }
        } else {
            throw new Error(data.error?.message || 'Login failed')
        }
        return data
    }

    const register = async (data: any) => {
        const res = await apiFetch('/auth/register', {
            method: 'POST',
            body: JSON.stringify(data)
        }, true)
        if (res.status === 204) {
            return { success: true }
        }
        const errorData = await res.json()
        const error = new Error(errorData.error?.message || 'Échec de l\'inscription') as any
        if (errorData.error?.details) {
            error.details = errorData.error.details
        }
        throw error
    }

    const logout = async () => {
        try {
            await apiFetch('/auth/logout', { method: 'DELETE' })
        } catch (e) {
            console.error("Logout error", e)
        } finally {
            setToken(null)
            setUser(null)
            localStorage.removeItem('token')
        }
    }

    const refreshProfile = async () => {
        if (!user?.id) return
        try {
            const profile = await getProfile(user.id)
            setUser(prev => prev ? {
                ...prev,
                phone: profile.phone,
                avatar_url: profile.avatar_url,
            } : prev)
        } catch (err) {
            console.error('Failed to refresh profile:', err)
        }
    }

    return (
        <AuthContext.Provider value={{ user, token, isLoading, login, register, logout, refreshProfile }}>
            {children}
        </AuthContext.Provider>
    )
}

export function useAuth() {
    const context = useContext(AuthContext)
    if (context === undefined) {
        throw new Error('useAuth must be used within an AuthProvider')
    }
    return context
}
