import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription } from '@/components/ui/alert';

export default function WhatsAppUpload() {
    const { data, setData, post, processing, errors, reset } = useForm({
        csv_file: null,
        message_type: 'text',
        message_content: '',
        image_file: null,
        audio_file: null,
    });

    const [success, setSuccess] = useState('');

    const submit = (e) => {
        e.preventDefault();
        post('/whatsapp/upload', {
            onSuccess: () => {
                setSuccess('Messages en cours d\'envoi!');
                reset();
            },
        });
    };

    return (
        <>
            <Head title="Upload WhatsApp CSV" />
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <Card>
                        <CardHeader>
                            <CardTitle>Envoyer des messages WhatsApp</CardTitle>
                            <CardDescription>
                                Uploadez un fichier CSV avec des numéros de téléphone marocains et envoyez des messages.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div>
                                    <Label htmlFor="csv_file">Fichier CSV</Label>
                                    <Input
                                        id="csv_file"
                                        type="file"
                                        accept=".csv"
                                        onChange={(e) => setData('csv_file', e.target.files[0])}
                                        required
                                    />
                                    {errors.csv_file && <p className="text-red-500 text-sm">{errors.csv_file}</p>}
                                </div>

                                <div>
                                    <Label htmlFor="message_type">Type de message</Label>
                                    <Select value={data.message_type} onValueChange={(value) => setData('message_type', value)}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="Sélectionnez le type" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="text">Texte</SelectItem>
                                            <SelectItem value="image">Image</SelectItem>
                                            <SelectItem value="audio">Audio</SelectItem>
                                        </SelectContent>
                                    </Select>
                                    {errors.message_type && <p className="text-red-500 text-sm">{errors.message_type}</p>}
                                </div>

                                <div>
                                    <Label htmlFor="message_content">Contenu du message</Label>
                                    <Input
                                        id="message_content"
                                        value={data.message_content}
                                        onChange={(e) => setData('message_content', e.target.value)}
                                        placeholder="Entrez le texte du message"
                                        required
                                    />
                                    {errors.message_content && <p className="text-red-500 text-sm">{errors.message_content}</p>}
                                </div>

                                {data.message_type === 'image' && (
                                    <div>
                                        <Label htmlFor="image_file">Fichier image</Label>
                                        <Input
                                            id="image_file"
                                            type="file"
                                            accept=".jpg,.jpeg,.png,.gif,.svg,.webp,.bmp"
                                            onChange={(e) => setData('image_file', e.target.files[0])}
                                            required
                                        />
                                        <p className="text-xs text-gray-500 mt-1">
                                            Formats acceptés: JPG, PNG, GIF, SVG, WebP, BMP (max 16MB)
                                        </p>
                                        {errors.image_file && <p className="text-red-500 text-sm">{errors.image_file}</p>}
                                    </div>
                                )}

                                {data.message_type === 'audio' && (
                                    <div>
                                        <Label htmlFor="audio_file">Fichier audio</Label>
                                        <Input
                                            id="audio_file"
                                            type="file"
                                            accept=".mp3,.aac,.ogg"
                                            onChange={(e) => setData('audio_file', e.target.files[0])}
                                            required
                                        />
                                        <p className="text-xs text-gray-500 mt-1">
                                            Formats acceptés: MP3, AAC, OGG (max 16MB)
                                        </p>
                                        {errors.audio_file && <p className="text-red-500 text-sm">{errors.audio_file}</p>}
                                    </div>
                                )}

                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Envoi en cours...' : 'Envoyer les messages'}
                                </Button>
                            </form>

                            {success && (
                                <Alert className="mt-4">
                                    <AlertDescription>{success}</AlertDescription>
                                </Alert>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}