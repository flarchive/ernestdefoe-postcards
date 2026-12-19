import app from 'flarum/admin/app';

/** A multipart upload (or a DELETE) to one of Postcards' cover endpoints. */
export function coverRequest<T>(method: 'POST' | 'DELETE', path: string, file?: File): Promise<T> {
  let body: FormData | undefined;

  if (file) {
    body = new FormData();
    body.append('cover', file);
  }

  return app.request<T>({
    method,
    url: `${app.forum.attribute('apiUrl')}${path}`,
    serialize: (raw: unknown) => raw,
    body,
  });
}

/** Opens the browser's file picker for one image. */
export function pickImage(onPick: (file: File) => void): void {
  const input = document.createElement('input');

  input.type = 'file';
  input.accept = 'image/jpeg,image/png,image/webp,image/gif';
  input.addEventListener('change', () => {
    const file = input.files?.[0];
    if (file) onPick(file);
  });
  input.click();
}
