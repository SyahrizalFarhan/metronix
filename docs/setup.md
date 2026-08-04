# Setup Project

## Clone Repository

```bash
git clone https://github.com/SyahrizalFarhan/metronix.git
```

## Masuk ke folder

```bash
cd metronix/apps/web
```

## Install Dependency

```bash
composer install
npm install
```

## Copy Environment

```bash
cp .env.example .env
```

## Generate Key

```bash
php artisan key:generate
```

## Migration

```bash
php artisan migrate
```

## Run

```bash
composer run dev
```