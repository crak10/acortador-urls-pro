# 🚀 Acortador de URLs Pro

Un acortador de URLs completo, seguro y moderno construido desde cero con **PHP puro (sin frameworks)** y **MySQL**. Este proyecto fue diseñado para demostrar habilidades avanzadas de desarrollo Full Stack, abarcando desde la seguridad del backend hasta la experiencia de usuario (UX) en el frontend.

## ✨ Características Principales

*   **Acortamiento rápido:** Genera códigos únicos de 6 caracteres alfanuméricos.
*   **Enlaces personalizados (Alias):** Permite al usuario elegir su propio código (ej. `miweb.com/r/mi-proyecto`).
*   **Fechas de expiración:** Los enlaces pueden configurarse para morir en 1, 7 o 30 días.
*   **Códigos QR automáticos:** Generación instantánea de un código QR para cada enlace.
*   **Estadísticas en tiempo real (AJAX):** El contador de clics se actualiza automáticamente cada 3 segundos sin recargar la página.
*   **Panel de Administración:** Área protegida con contraseña para ver todos los enlaces, borrarlos y monitorear su rendimiento.
*   **Diseño Mobile-First:** Interfaz limpia y moderna construida con Bootstrap 5.

## 🛠️ Tecnologías Utilizadas

*   **Backend:** PHP 8 (Programación Orientada a Objetos, PDO, Sesiones).
*   **Base de Datos:** MySQL.
*   **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript Vanilla (Fetch API).
*   **Servidor:** Apache con `mod_rewrite` para URLs amigables.

## 🔒 Seguridad Implementada

*   **Inyección SQL:** Prevenida al 100% utilizando Consultas Preparadas (PDO) con emulación desactivada.
*   **XSS (Cross-Site Scripting):** Prevenido escapando todas las salidas HTML con `htmlspecialchars()`.
*   **Fuerza Bruta y Fijación de Sesión:** Uso de `session_regenerate_id()` al iniciar sesión.
*   **Contraseñas:** Almacenadas usando hashes seguros con `password_hash()` y verificadas con `password_verify()`.
*   **Formularios:** Patrón PRG (Post-Redirect-Get) para evitar el reenvío de datos al recargar la página.

## 🚀 Instalación y Configuración Local (XAMPP)

Sigue estos pasos para correr el proyecto en tu máquina:

1. **Clonar el repositorio** dentro de tu carpeta `htdocs` de XAMPP:
   ```bash
   git clone https://github.com/tu-usuario/acortador-urls.git


creado por Luighy (crak_10) como proyecto de portafolio.