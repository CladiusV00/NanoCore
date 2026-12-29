# Guía de la Librería de Storage (Almacenamiento)

**Versión**: 1.0
**Ubicación**: `Lib/Storage/`
**Configuración**: `Config/storage.php`

---

## 1. Visión general

La librería de almacenamiento de NanoCore proporciona una abstracción simple y segura para gestionar archivos subidos, con soporte para:

- **Drivers intercambiables** (actualmente solo `local`)
- **Procesamiento de imágenes** (validación y sanitización)
- **Seguridad**: validación de rutas, permisos restrictivos, sanitización de WebP
- **API fluida** mediante `StorageManager`

---

## 2. Arquitectura

```
Lib/Storage/
├── StorageDriver.php          # Interfaz del driver (contrato)
├── LocalStorageDriver.php     # Implementación local (filesystem)
├── StorageManager.php         # Fachada principal (API pública)
├── ImageProcessor.php         # Procesador de imágenes/avatares
```

La configuración del driver está en `Config/storage.php`.

### Principios de diseño

| Principio | Aplicación |
|-----------|------------|
| **Dependency Inversion** | `StorageManager` depende de `StorageDriver` (interfaz), no de implementación concreta |
| **Single Responsibility** | Cada clase tiene una única responsabilidad: driver, manager, processor |
| **Open/Closed** | Nuevos drivers (S3, FTP, etc.) se añaden implementando `StorageDriver` sin tocar código existente |
| **Fail-safe** | Validaciones estrictas, permisos restrictivos (0640/0750), sanitización de WebP |

---

## 3. Configuración

### `Config/storage.php`

```php
return [
    'driver' => getenv('STORAGE_DRIVER') ?: 'local',
    'local' => [
        'root' => getenv('STORAGE_LOCAL_ROOT') ?: dirname(__DIR__) . '/Storage/Uploads',
    ],
];
```

### Variables de entorno

| Variable | Descripción | Valor por defecto |
|----------|-------------|-------------------|
| `STORAGE_DRIVER` | Driver a usar (`local`) | `local` |
| `STORAGE_LOCAL_ROOT` | Ruta absoluta al directorio de almacenamiento | `Storage/Uploads` |

### Ejemplo `.env`

```bash
STORAGE_DRIVER=local
STORAGE_LOCAL_ROOT=/var/www/nanocore/storage/uploads
```

---

## 4. Uso básico

### 4.1 Obtener el manager

```php
use Lib\Storage\StorageManager;

$storage = StorageManager::fromConfig();
```

### 4.2 Guardar un archivo (`put`)

```php
// $sourcePath = ruta al archivo temporal (ej. $_FILES['avatar']['tmp_name'])
// $key = identificador único para el archivo (ej. 'avatars/user_123.jpg')

$storage->put('avatars/user_123.jpg', $sourcePath);
```

**Comportamiento:**
- Crea directorios intermedios si no existen (permisos 0750)
- Copia el archivo al destino
- Aplica permisos 0640 al archivo guardado
- Lanza `RuntimeException` si falla

### 4.3 Obtener ruta absoluta (`path`)

```php
$absolutePath = $storage->path('avatars/user_123.jpg');

if ($absolutePath !== null) {
    // El archivo existe, servirlo
    header('Content-Type: image/jpeg');
    readfile($absolutePath);
} else {
    // Archivo no encontrado
    http_response_code(404);
}
```

**Seguridad:** Valida que la ruta resuelta esté dentro del root configurado (previene path traversal).

### 4.4 Eliminar archivo (`delete`)

```php
$storage->delete('avatars/user_123.jpg');
```

---

## 5. Procesamiento de imágenes (`ImageProcessor`)

`ImageProcessor` valida, normaliza y sanitiza imágenes subidas. `normalizeAvatar()` ofrece una política preparada para imágenes de perfil.

### 5.1 Límites de seguridad

| Límite | Valor | Constante |
|--------|-------|-----------|
| Tamaño máximo | 5 MB | `MAX_BYTES` |
| Píxeles máximos | 12 MP | `MAX_PIXELS` |
| Borde máximo | 512 px | `MAX_EDGE` |
| Formatos permitidos | JPEG, PNG, WebP | — |

### 5.2 Uso típico (subida de avatar)

```php
use Lib\Storage\ImageProcessor;
use Lib\Storage\StorageManager;

$processor = new ImageProcessor();
$storage = StorageManager::fromConfig();

// 1. Procesar archivo subido ($_FILES['avatar'])
$result = $processor->normalizeAvatar($_FILES['avatar']);
// $result = ['path' => '/tmp/avatar_abc123', 'extension' => 'jpg']

// 2. Guardar en storage con clave única
$key = 'avatars/user_' . $userId . '.' . $result['extension'];
$storage->put($key, $result['path']);

// 3. Limpiar archivo temporal
@unlink($result['path']);
```

### 5.3 Qué hace `normalizeAvatar()`

1. **Valida error de subida** (`UPLOAD_ERR_OK`)
2. **Valida tamaño** (≤ 5 MB)
3. **Valida que sea archivo subido real** (`is_uploaded_file`)
4. **Valida MIME type** (`finfo`): JPEG, PNG, WebP
5. **Valida dimensiones** (`getimagesize`): ≤ 12 MP, coherencia MIME
6. **Si WebP**: Sanitiza (elimina metadata EXIF/XMP, valida estructura de chunks)
7. **Si GD disponible**: Redimensiona a max 512px (mantiene aspect ratio), re-codifica (JPEG 86% / PNG nivel 6)
8. **Si no hay GD**: Copia archivo temporal tal cual (sin redimensionar)
9. **Retorna**: `['path' => string, 'extension' => 'jpg'|'png'|'webp']`

### 5.4 Sanitización WebP (detalle)

WebP puede contener metadata peligrosa (EXIF, XMP) y chunks malformados. El procesador:

- Valida firma RIFF/WEBP
- Valida tamaño declarado vs real
- Recorre chunks: solo permite `VP8 `, `VP8L`, `VP8X`, `ALPH`, `ICCP`
- Elimina chunks `EXIF`, `XMP `
- En `VP8X`: limpia flags de animación/transparencia no deseados
- Reconstruye archivo limpio
- Lanza excepción si: chunks inválidos, múltiples imágenes, metadata sin header extendido

---

## 6. Driver Local (`LocalStorageDriver`)

### 6.1 Constructor

```php
$driver = new LocalStorageDriver('/ruta/absoluta/al/storage');
```

### 6.2 Validación de claves (`resolve`)

Rechaza claves que:
- Estén vacías
- Empiecen con `/`
- Contengan null bytes
- Contengan `..` (path traversal)

### 6.3 Permisos aplicados

| Elemento | Permisos | Razón |
|----------|----------|-------|
| Directorios | `0750` | Solo owner/group pueden leer/escribir |
| Archivos | `0640` | Solo owner puede escribir, group leer |

---

## 7. Ejemplos completos

### 7.1 Guardar una imagen procesada

```php
use Lib\Storage\ImageProcessor;
use Lib\Storage\StorageManager;

$processor = new ImageProcessor();
$storage = StorageManager::fromConfig();
$result = $processor->normalizeAvatar($_FILES['image']);

$key = 'images/' . bin2hex(random_bytes(16)) . '.' . $result['extension'];
$storage->put($key, $result['path']);

if (!unlink($result['path'])) {
    throw new RuntimeException('No se pudo eliminar el archivo temporal procesado.');
}
```

### 7.2 Obtener la ruta de un archivo guardado

```php
use Lib\Storage\StorageManager;

$storage = StorageManager::fromConfig();
$path = $storage->path('images/example.jpg');

if ($path === null) {
    throw new RuntimeException('El archivo no existe.');
}

// Valida el tipo de contenido y los permisos antes de servir archivos por HTTP.
```

---

## 8. Extensibilidad: Crear un driver personalizado

Para añadir soporte a S3, FTP, etc.:

```php
// Lib/Storage/S3StorageDriver.php

namespace Lib\Storage;

use Aws\S3\S3Client;
use RuntimeException;

final class S3StorageDriver implements StorageDriver
{
    private S3Client $client;
    private string $bucket;

    public function __construct(array $config)
    {
        $this->client = new S3Client([
            'region'  => $config['region'],
            'version' => 'latest',
            'credentials' => [
                'key'    => $config['key'],
                'secret' => $config['secret'],
            ],
        ]);
        $this->bucket = $config['bucket'];
    }

    public function put(string $key, string $sourcePath): void
    {
        $result = $this->client->putObject([
            'Bucket' => $this->bucket,
            'Key'    => $key,
            'SourceFile' => $sourcePath,
            'ACL'    => 'private',
        ]);
        if (!isset($result['ObjectURL'])) {
            throw new RuntimeException('Falló la subida a S3');
        }
    }

    public function path(string $key): ?string
    {
        // S3 no tiene "path local", retorna URL firmada o null
        try {
            $cmd = $this->client->getCommand('GetObject', [
                'Bucket' => $this->bucket,
                'Key'    => $key,
            ]);
            $request = $this->client->createPresignedRequest($cmd, '+1 hour');
            return (string) $request->getUri();
        } catch (\Throwable) {
            return null;
        }
    }

    public function delete(string $key): void
    {
        $this->client->deleteObject([
            'Bucket' => $this->bucket,
            'Key'    => $key,
        ]);
    }
}
```

Luego registrar en `StorageManager::fromConfig()`:

```php
// En StorageManager::fromConfig()
$driver = $config['driver'] ?? 'local';

return match ($driver) {
    'local' => new self(new LocalStorageDriver($config['local']['root'])),
    's3'    => new self(new S3StorageDriver($config['s3'])),
    default => throw new RuntimeException("Driver '$driver' no soportado"),
};
```

---

## 9. Buenas prácticas de seguridad

| Práctica | Implementación |
|----------|----------------|
| **Validar MIME real** | `finfo` + `getimagesize` (no confiar en `$_FILES['type']`) |
| **Limitar tamaño** | `MAX_BYTES` (5 MB) + validación en PHP (`upload_max_filesize`) |
| **Sanitizar nombres** | `resolve()` rechaza `..`, `/`, null bytes |
| **Permisos restrictivos** | Directorios 0750, archivos 0640 |
| **No ejecutar uploads** | Servir via PHP (`readfile`) con `Content-Type` validado |
| **Limpieza temporal** | `@unlink($tempPath)` tras guardar |
| **WebP seguro** | Parser de chunks que elimina metadata y valida estructura |

---

## 10. Solución de problemas

| Error | Causa | Solución |
|-------|-------|----------|
| `El archivo temporal no está disponible` | `$_FILES['x']['tmp_name']` vacío | Verificar `enctype="multipart/form-data"` en form |
| `No se pudo crear el directorio` | Permisos en `STORAGE_LOCAL_ROOT` | `chown -R www-data:www-data /path/to/storage` |
| `La imagen tiene dimensiones no válidas` | Imagen > 12 MP o corrupta | Redimensionar antes de subir |
| `El archivo WebP no es válido` | WebP animado, corrupto o con metadata rara | Convertir a JPEG/PNG antes de subir |
| `No se pudo preparar la imagen` | GD no instalado o memoria insuficiente | Instalar `php-gd` o aumentar `memory_limit` |

---

## 11. Referencia rápida de API

### `StorageManager`

| Método | Firma | Descripción |
|--------|-------|-------------|
| `fromConfig()` | `static function fromConfig(): self` | Factory desde `Config/storage.php` |
| `put()` | `function put(string $key, string $sourcePath): void` | Guarda archivo temporal en storage |
| `path()` | `function path(string $key): ?string` | Retorna ruta absoluta o `null` si no existe |
| `delete()` | `function delete(string $key): void` | Elimina archivo del storage |

### `ImageProcessor`

| Método | Firma | Descripción |
|--------|-------|-------------|
| `normalizeAvatar()` | `function normalizeAvatar(array $upload): array` | Procesa `$_FILES['campo']` → `['path', 'extension']` |

### `LocalStorageDriver`

| Método | Firma | Descripción |
|--------|-------|-------------|
| `__construct()` | `function __construct(string $root)` | Root absoluto del storage |
| `put()` | `function put(string $key, string $sourcePath): void` | Implementa `StorageDriver::put` |
| `path()` | `function path(string $key): ?string` | Implementa `StorageDriver::path` |
| `delete()` | `function delete(string $key): void` | Implementa `StorageDriver::delete` |

---

## 12. Testing

```php
// tests/StorageTest.php

use Lib\Storage\LocalStorageDriver;
use Lib\Storage\ImageProcessor;
use Lib\Storage\StorageManager;

class StorageTest extends TestCase
{
    private string $testRoot;
    private LocalStorageDriver $driver;

    protected function setUp(): void
    {
        $this->testRoot = sys_get_temp_dir() . '/nanocore_storage_test_' . uniqid();
        mkdir($this->testRoot, 0750, true);
        $this->driver = new LocalStorageDriver($this->testRoot);
    }

    protected function tearDown(): void
    {
        $this->cleanDir($this->testRoot);
        rmdir($this->testRoot);
    }

    public function testPutAndPath(): void
    {
        $source = $this->createTestFile('hello.txt', 'Hola mundo');
        $this->driver->put('test/hello.txt', $source);
        
        $path = $this->driver->path('test/hello.txt');
        $this->assertNotNull($path);
        $this->assertStringContainsString('hello.txt', $path);
        $this->assertEquals('Hola mundo', file_get_contents($path));
        
        @unlink($source);
    }

    public function testPathTraversalBlocked(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->driver->put('../../etc/passwd', __FILE__);
    }

    public function testDelete(): void
    {
        $source = $this->createTestFile('delete.txt', 'borrar');
        $this->driver->put('test/delete.txt', $source);
        $this->driver->delete('test/delete.txt');
        $this->assertNull($this->driver->path('test/delete.txt'));
        @unlink($source);
    }

    public function testImageProcessorValidJpeg(): void
    {
        $processor = new ImageProcessor();
        $source = $this->createTestImage(200, 200, 'jpeg');
        
        $result = $processor->normalizeAvatar([
            'tmp_name' => $source,
            'size' => filesize($source),
            'error' => UPLOAD_ERR_OK,
            'name' => 'test.jpg',
            'type' => 'image/jpeg',
        ]);
        
        $this->assertArrayHasKey('path', $result);
        $this->assertArrayHasKey('extension', $result);
        $this->assertInArray($result['extension'], ['jpg', 'png', 'webp']);
        @unlink($result['path']);
        @unlink($source);
    }

    private function createTestFile(string $name, string $content): string
    {
        $path = sys_get_temp_dir() . '/' . $name;
        file_put_contents($path, $content);
        return $path;
    }

    private function createTestImage(int $w, int $h, string $format): string
    {
        $img = imagecreatetruecolor($w, $h);
        $color = imagecolorallocate($img, 255, 0, 0);
        imagefill($img, 0, 0, $color);
        $path = sys_get_temp_dir() . "/test_img_{$w}x{$h}.{$format}";
        $format === 'jpeg' ? imagejpeg($img, $path, 90) : imagepng($img, $path);
        imagedestroy($img);
        return $path;
    }

    private function cleanDir(string $dir): void
    {
        $files = glob($dir . '/*');
        foreach ($files as $file) {
            is_dir($file) ? $this->cleanDir($file) : @unlink($file);
        }
    }
}
```

---

## 13. Changelog

| Versión | Fecha | Cambios |
|---------|-------|---------|
| 1.0 | 2026-10-26 | Versión inicial: `StorageDriver`, `LocalStorageDriver`, `StorageManager`, `ImageProcessor`, config |

---

**¿Preguntas?** Revisa el código en `Lib/Storage/` y adapta los ejemplos al sistema de autenticación y persistencia de tu aplicación.