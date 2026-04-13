<!DOCTYPE html>
<html class="light" lang="es">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Logistica Sureste<?php echo isset($pageTitle) ? " — {$pageTitle}" : ''; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script>
tailwind.config = {
    darkMode: "class",
    theme: {
        extend: {
            colors: {
                "secondary-fixed-dim":"#c1d8e4","tertiary-dim":"#005e53","on-secondary-fixed":"#2d424c",
                "on-primary":"#f5f8ff","on-primary-container":"#375472","outline":"#5a8092",
                "on-surface":"#0a3747","surface":"#f4faff","on-primary-fixed-variant":"#415e7d",
                "error-container":"#fe8983","surface-container-highest":"#c1e8fd","on-primary-fixed":"#23415f",
                "on-background":"#0a3747","secondary-dim":"#415660","primary-fixed-dim":"#b9d7fb",
                "error-dim":"#4e0309","surface-tint":"#446180","surface-container-lowest":"#ffffff",
                "surface-dim":"#b2e1f8","inverse-on-surface":"#929fa6","tertiary-fixed":"#a2ffed",
                "on-tertiary":"#e3fff7","on-surface-variant":"#3e6475","on-tertiary-fixed-variant":"#006f62",
                "on-secondary-fixed-variant":"#495f69","primary-container":"#d0e4ff","primary":"#446180",
                "secondary-container":"#cfe6f2","background":"#f4faff","on-tertiary-fixed":"#005046",
                "inverse-primary":"#b1cff3","primary-dim":"#375573","primary-fixed":"#d0e4ff",
                "on-tertiary-container":"#006458","surface-container-high":"#cdedfe","on-error-container":"#752121",
                "on-error":"#fff7f6","tertiary-container":"#a2ffed","surface-bright":"#f4faff",
                "surface-container":"#d9f2ff","tertiary-fixed-dim":"#94f0df","surface-variant":"#c1e8fd",
                "surface-container-low":"#e7f6ff","inverse-surface":"#041015","error":"#9f403d",
                "secondary-fixed":"#cfe6f2","outline-variant":"#91b8cb","secondary":"#4d626c",
                "on-secondary-container":"#40555f","on-secondary":"#f2faff","tertiary":"#006b5f"
            },
            borderRadius: { DEFAULT:"0.125rem","lg":"0.25rem","xl":"0.5rem","full":"0.75rem" },
            fontFamily: { headline:["Manrope"], body:["Inter"], label:["Inter"] }
        }
    }
}
</script>
<style>
    body { font-family: 'Inter', sans-serif; }
    h1,h2,h3,h4,.font-headline { font-family: 'Manrope', sans-serif; }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24; }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    <?php echo $extraCss ?? ''; ?>
</style>
</head>
