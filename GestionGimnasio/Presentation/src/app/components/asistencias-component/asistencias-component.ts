import { HttpClient } from '@angular/common/http';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatIconModule } from '@angular/material/icon';

import { environment } from '../../../environments/environment';
import { AsistenciaItem } from '../../shared/models/interfaces';

const API_URL = `${environment.servidor}/asistencias`;

@Component({
  selector: 'app-asistencias-component',
  imports: [FormsModule, MatIconModule],
  template: `
    <section class="max-w-7xl mx-auto space-y-6" aria-labelledby="asist-title">
      <header>
        <p class="text-xs font-bold uppercase tracking-widest text-[#ffd100]">Control de Acceso</p>
        <h1 id="asist-title" class="text-2xl sm:text-3xl font-extrabold text-[#f5f5f7]">
          Asistencias y Validación de Ingreso
        </h1>
        <p class="text-sm text-[#a1a1aa] mt-1">
          Valida el código del socio (ej. GYM-CLI-0001) para registrar su entrada al gimnasio.
        </p>
      </header>

      <section class="gym-card p-5 border-[#ffd100]/40">
        <form (ngSubmit)="validarIngreso()" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
          <div class="flex-1">
            <label for="codigo-qr" class="block text-xs font-semibold text-[#a1a1aa] mb-1">
              Código del Socio
            </label>
            <input
              id="codigo-qr"
              name="codigo_qr"
              type="text"
              [(ngModel)]="codigoQr"
              placeholder="Ej. GYM-CLI-0001"
              class="w-full rounded-lg bg-[#1c1c22] border border-[#2a2a33] px-3.5 py-2.5 text-sm font-mono text-[#ffd100]"
            />
          </div>
          <button type="submit" [disabled]="validando()" class="btn-gym-primary inline-flex items-center justify-center gap-2">
            <mat-icon class="!text-lg !h-5 !w-5">qr_code_scanner</mat-icon>
            <span>{{ validando() ? 'Validando...' : 'Registrar Ingreso' }}</span>
          </button>
        </form>

        @if (resultado(); as res) {
          <div
            role="status"
            [class]="
              res.permitido
                ? 'mt-4 rounded-lg p-3.5 bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 text-sm'
                : 'mt-4 rounded-lg p-3.5 bg-red-500/15 border border-red-500/40 text-red-300 text-sm'
            "
          >
            {{ res.mensaje }}
          </div>
        }
      </section>

      <div class="gym-card overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-[#1c1c22] text-xs uppercase text-[#a1a1aa] border-b border-[#2a2a33]">
            <tr>
              <th class="px-4 py-3">Fecha y Hora</th>
              <th class="px-4 py-3">Socio</th>
              <th class="px-4 py-3">Código</th>
              <th class="px-4 py-3">Acceso</th>
              <th class="px-4 py-3">Observación</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#2a2a33]">
            @for (a of asistencias(); track a.id) {
              <tr class="hover:bg-[#1c1c22]/60">
                <td class="px-4 py-3 text-xs text-[#a1a1aa] whitespace-nowrap">{{ a.fecha_hora }}</td>
                <td class="px-4 py-3 font-semibold text-[#f5f5f7]">{{ a.cliente_nombre }}</td>
                <td class="px-4 py-3 font-mono text-xs text-[#ffd100]">{{ a.codigo_qr }}</td>
                <td class="px-4 py-3">
                  <span
                    [class]="
                      a.acceso_permitido
                        ? 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/15 text-emerald-300'
                        : 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-500/15 text-red-300'
                    "
                  >
                    {{ a.acceso_permitido ? 'Permitido' : 'Denegado' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-xs text-[#a1a1aa]">{{ a.observacion || '—' }}</td>
              </tr>
            }
          </tbody>
        </table>
      </div>
    </section>
  `,
})
export class AsistenciasComponent implements OnInit {
  private readonly http = inject(HttpClient);

  public readonly asistencias = signal<AsistenciaItem[]>([]);
  public readonly validando = signal(false);
  public readonly resultado = signal<{ permitido: boolean; mensaje: string } | null>(null);
  public codigoQr = '';

  ngOnInit(): void {
    this.cargar();
  }

  public cargar(): void {
    this.http.get<{ data: AsistenciaItem[] }>(API_URL).subscribe({
      next: (res) => this.asistencias.set(res.data ?? []),
    });
  }

  public validarIngreso(): void {
    const codigo = this.codigoQr.trim();
    if (!codigo) {
      return;
    }
    this.validando.set(true);
    this.resultado.set(null);

    this.http
      .post<{ acceso_permitido?: boolean; message?: string; observacion?: string }>(
        `${API_URL}/escanear-qr`,
        { codigo_qr: codigo }
      )
      .subscribe({
        next: (res) => {
          this.validando.set(false);
          this.codigoQr = '';
          this.resultado.set({
            permitido: Boolean(res.acceso_permitido),
            mensaje: res.message ?? res.observacion ?? 'Validación completada.',
          });
          this.cargar();
        },
        error: (err) => {
          this.validando.set(false);
          this.resultado.set({
            permitido: false,
            mensaje: err?.error?.error ?? 'Código no válido o acceso denegado.',
          });
        },
      });
  }
}