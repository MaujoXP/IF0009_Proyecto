import { Component } from '@angular/core';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';

@Component({
  selector: 'app-error404-component',
  imports: [RouterLink, MatIconModule],
  template: `
    <main class="min-h-[70vh] flex items-center justify-center px-4">
      <section class="gym-card max-w-md w-full p-8 text-center">
        <mat-icon class="!text-5xl !h-12 !w-12 text-[#ffd100] mb-3">search_off</mat-icon>
        <p class="text-xs font-bold uppercase tracking-widest text-[#ffd100]">Error 404</p>
        <h1 class="text-2xl font-extrabold text-[#f5f5f7] mt-1">Página no encontrada</h1>
        <p class="text-sm text-[#a1a1aa] mt-2">
          La ruta solicitada no existe en la plataforma de gestión del gimnasio.
        </p>
        <a routerLink="/dashboard" class="btn-gym-primary inline-block mt-6 no-underline">
          Ir al Inicio
        </a>
      </section>
    </main>
  `,
})
export class Error404Component {}