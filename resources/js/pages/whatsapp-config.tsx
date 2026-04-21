import { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Alert, AlertDescription } from '@/components/ui/alert';

interface ConfigProps {
    config: {
        delay_enabled: boolean;
        delay_min: number;
        delay_max: number;
    };
}

export default function WhatsAppConfig({ config }: ConfigProps) {
    const { data, setData, post, processing, errors, recentlySuccessful } = useForm({
        delay_enabled: config.delay_enabled,
        delay_min: config.delay_min,
        delay_max: config.delay_max,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/whatsapp/config');
    };

    return (
        <>
            <Head title="Configuration WhatsApp" />
            <div className="py-12">
                <div className="max-w-2xl mx-auto sm:px-6 lg:px-8">
                    <div className="space-y-6">
                        {/* Header */}
                        <div>
                            <h2 className="text-2xl font-bold text-gray-900">
                                Configuration WhatsApp
                            </h2>
                            <p className="mt-2 text-sm text-gray-600">
                                Gérez les paramètres de délai pour les envois WhatsApp. Ces valeurs contrôlent le délai aléatoire appliqué entre chaque message pour éviter le rate-limiting.
                            </p>
                        </div>

                        {/* Success Alert */}
                        {recentlySuccessful && (
                            <Alert className="bg-green-50 border-green-200">
                                <AlertDescription className="text-green-800">
                                    ✓ Configuration mise à jour avec succès
                                </AlertDescription>
                            </Alert>
                        )}

                        {/* Configuration Card */}
                        <Card>
                            <CardHeader>
                                <CardTitle>Paramètres de Délai</CardTitle>
                                <CardDescription>
                                    Configurez le délai aléatoire appliqué entre chaque envoi de message
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form onSubmit={submit} className="space-y-6">
                                    {/* Delay Enabled */}
                                    <div className="space-y-3">
                                        <Label htmlFor="delay_enabled">Activer les délais aléatoires</Label>
                                        <Select
                                            value={data.delay_enabled ? 'enabled' : 'disabled'}
                                            onValueChange={(value) =>
                                                setData('delay_enabled', value === 'enabled')
                                            }
                                        >
                                            <SelectTrigger id="delay_enabled">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="enabled">✓ Activé</SelectItem>
                                                <SelectItem value="disabled">✗ Désactivé</SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p className="text-xs text-gray-500">
                                            Lorsqu'activé, un délai aléatoire entre min et max secondes est appliqué
                                        </p>
                                        {errors.delay_enabled && (
                                            <p className="text-red-600 text-sm">{errors.delay_enabled}</p>
                                        )}
                                    </div>

                                    {/* Delay Min */}
                                    <div className="space-y-3">
                                        <Label htmlFor="delay_min">Délai minimum (en secondes)</Label>
                                        <Input
                                            id="delay_min"
                                            type="number"
                                            min="0"
                                            max="60"
                                            value={data.delay_min}
                                            onChange={(e) =>
                                                setData('delay_min', parseInt(e.currentTarget.value) || 0)
                                            }
                                            disabled={processing}
                                        />
                                        <div className="flex items-center justify-between">
                                            <p className="text-xs text-gray-500">
                                                Minimum: 0 secondes | Maximum: 60 secondes
                                            </p>
                                            <span className="text-sm font-semibold text-blue-600">
                                                {data.delay_min}s
                                            </span>
                                        </div>
                                        {errors.delay_min && (
                                            <p className="text-red-600 text-sm">{errors.delay_min}</p>
                                        )}
                                    </div>

                                    {/* Delay Max */}
                                    <div className="space-y-3">
                                        <Label htmlFor="delay_max">Délai maximum (en secondes)</Label>
                                        <Input
                                            id="delay_max"
                                            type="number"
                                            min="0"
                                            max="60"
                                            value={data.delay_max}
                                            onChange={(e) =>
                                                setData('delay_max', parseInt(e.currentTarget.value) || 0)
                                            }
                                            disabled={processing}
                                        />
                                        <div className="flex items-center justify-between">
                                            <p className="text-xs text-gray-500">
                                                Minimum: 0 secondes | Maximum: 60 secondes
                                            </p>
                                            <span className="text-sm font-semibold text-blue-600">
                                                {data.delay_max}s
                                            </span>
                                        </div>
                                        {errors.delay_max && (
                                            <p className="text-red-600 text-sm">{errors.delay_max}</p>
                                        )}
                                    </div>

                                    {/* Info Box */}
                                    <div className="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                        <h4 className="font-semibold text-blue-900 mb-2">💡 À propos des délais</h4>
                                        <ul className="text-sm text-blue-800 space-y-1">
                                            <li>
                                                • Les délais sont appliqués <strong>de manière cumulative</strong> sur chaque message
                                            </li>
                                            <li>
                                                • Exemple: Si min=1s et max=5s, les messages auront des délais: 0s, 3s, 7s, 12s, etc.
                                            </li>
                                            <li>
                                                • Cela évite le <strong>rate-limiting</strong> de l'API WhatsApp
                                            </li>
                                            <li>
                                                • Les valeurs sont sauvegardées dans le fichier <code className="bg-blue-100 px-1 rounded">.env</code>
                                            </li>
                                        </ul>
                                    </div>

                                    {/* Submit Button */}
                                    <div className="flex items-center gap-4 pt-4">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                            className="bg-blue-600 hover:bg-blue-700"
                                        >
                                            {processing ? 'Enregistrement...' : 'Enregistrer la configuration'}
                                        </Button>
                                        {processing && (
                                            <span className="text-sm text-gray-500">Mise à jour en cours...</span>
                                        )}
                                    </div>
                                </form>
                            </CardContent>
                        </Card>

                        {/* Current Values Display */}
                        <Card className="bg-gray-50">
                            <CardHeader>
                                <CardTitle className="text-base">Valeurs actuelles</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="grid grid-cols-3 gap-4">
                                    <div>
                                        <p className="text-xs text-gray-600 uppercase font-semibold">État</p>
                                        <p className="text-lg font-bold mt-1">
                                            {data.delay_enabled ? '✓ Activé' : '✗ Désactivé'}
                                        </p>
                                    </div>
                                    <div>
                                        <p className="text-xs text-gray-600 uppercase font-semibold">Min</p>
                                        <p className="text-lg font-bold text-blue-600 mt-1">{data.delay_min}s</p>
                                    </div>
                                    <div>
                                        <p className="text-xs text-gray-600 uppercase font-semibold">Max</p>
                                        <p className="text-lg font-bold text-blue-600 mt-1">{data.delay_max}s</p>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}
