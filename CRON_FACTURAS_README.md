# INSTRUCCIONES PARA CONFIGURAR CRON DE FACTURAS DE RENOVACIÓN

## Resumen
Se han creado dos comandos para generar facturas automáticas cuando las suscripciones de Stripe se renuevan:

1. **`cron:facturas-renovacion`** - Comando principal optimizado y simple
2. **`cron:generate-renewal-invoices`** - Comando detallado con más información de debug

## Configuración en cPanel

### Comando recomendado para producción:
```bash
/usr/local/bin/php /home/tuusuario/public_html/insitu-laravel/artisan cron:facturas-renovacion
```

### Configuración del cron en cPanel:
1. **Frecuencia**: Cada hora (0 * * * *)
2. **Comando completo**:
```bash
0 * * * * /usr/local/bin/php /home/tuusuario/public_html/insitu-laravel/artisan cron:facturas-renovacion >> /home/tuusuario/logs/cron-facturas.log 2>&1
```

## Funcionamiento del Cron

### Lo que hace el cron:
1. **Busca usuarios** con registros en `StripeCompraBorrador`
2. **Obtiene el registro más reciente** de cada usuario
3. **Verifica en Stripe** que la suscripción esté activa
4. **Comprueba si es momento de renovación**:
   - Está dentro del período actual de facturación
   - Han pasado al menos 6 horas desde el inicio del período
   - No existe ya una factura para este período
5. **Genera la factura PDF** automáticamente
6. **Registra todo en logs** para seguimiento

### Verificaciones de seguridad:
- ✅ Solo procesa suscripciones activas
- ✅ Evita duplicar facturas
- ✅ Registra todos los errores en logs
- ✅ Manejo de errores de Stripe
- ✅ Verificación de que el usuario existe

## Comandos para testing

### Probar en modo test (sin generar facturas reales):
```bash
php artisan cron:facturas-renovacion --test
```

### Probar con más detalles:
```bash
php artisan cron:generate-renewal-invoices --dry-run
```

## Logs y Monitoreo

### Archivos de log:
- **Laravel log**: `storage/logs/laravel.log`
- **Cron específico**: `storage/logs/cron-facturas-renovacion.log`

### Logs importantes a monitorear:
```
=== CRON FACTURAS RENOVACIÓN INICIADO ===
=== CRON FACTURAS RENOVACIÓN COMPLETADO ===
```

## Estructura de archivos creados

### Comandos Artisan:
- `app/Console/Commands/CronFacturasRenovacionCommand.php` - Comando principal
- `app/Console/Commands/GenerateSubscriptionRenewalInvoicesCommand.php` - Comando detallado

### Configuración:
- `app/Console/Kernel.php` - **NO requiere configuración** (Laravel carga automáticamente los comandos)
- Los comandos se ejecutarán desde cPanel, no desde el scheduler de Laravel

### Funciones de StripeController:
- `executeRenewalInvoicesCron()` - API endpoint opcional
- `getCronSubscriptionInfo()` - Función específica para el cron

## Ruta API opcional (para ejecución manual)
```
POST /api/execute-renewal-invoices-cron
```

## Notas importantes

1. **El cron es autónomo**: No depende de interacciones del usuario
2. **Usa el modelo StripeCompraBorrador**: Como solicitaste
3. **Funciones exclusivas**: No modifica las funciones existentes
4. **Manejo robusto de errores**: Continúa aunque falle un usuario
5. **Logs detallados**: Para monitoreo y debug

## Ejemplo de log exitoso:
```
[2025-10-01 07:56:48] local.INFO: === CRON FACTURAS RENOVACIÓN INICIADO ===
[2025-10-01 07:56:48] local.INFO: Usuarios encontrados: 8
[2025-10-01 07:56:51] local.INFO: === CRON FACTURAS RENOVACIÓN COMPLETADO === 
{"usuarios_procesados":8,"facturas_generadas":0,"errores":0,"modo_test":true}
```
