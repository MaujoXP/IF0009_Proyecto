import { HttpClient } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatIconModule } from '@angular/material/icon';

import { environment } from '../../../environments/environment';
import { ClaseItem } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth.service';

const API_URL = `${environment.servidor}/clases`;

@Component({
  selector: 'app-clases-component',
  imports: [FormsModule, MatIconModule],
  template: `
    <section class="max-w-7xl mx-auto space-y-6" aria-labelledby="clases-title">
      <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-widest text-[#ffd100]">Entrenamiento</p>
          <h1 id="clases-title" class="text-2xl sm:text-3xl font-extrabold text-[#f5f5f7]">
            Clases Grupales
          </h1>
          <p class="text-sm text-[#a1a1aa] mt-1">Horarios, instructores y cupos del gimnasio.</p>
        </div>
        @if (esStaff()) {
          <button type="button" (click)="abrirNueva()" class="btn-gym-primary inline-flex items-center gap-2 self-start sm:self-auto">
            <mat-icon class="!text-lg !h-5 !w-5">add</mat-icon>
            <span>Nueva Clase</span>
          </button>
        }
      </header>

      @if (mensaje()) {
        <div role="status" class="gym-card p-3.5 border-emerald-500/40 bg-emerald-500/10 text-emerald-300 text-sm">{{ mensaje() }}</div>
      }
      @if (error()) {
        <div role="alert" class="gym-card p-3.5 border-red-500/40 bg-red-500/10 text-red-300 text-sm">{{ error() }}</div>
      }

      @if (mostrarForm() && esStaff()) {
        <section class="gym-card p-6 border-[#ffd100]/40">
          <h2 class="text-lg font-bold text-[#ffd100] mb-4">
            {{ editandoId() === null ? 'Crear Clase Grupal' : 'Editar Clase Grupal' }}
          </h2>
          <form (ngSubmit)="guardar()" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
              <label for="c-nom" class="block text-xs text-[#a1a1aa] mb-1">Nombre *</label>
              <input id="c-nom" name="nombre" type="text" required [(ngModel)]="formClase.nombre"
                class="w-full rounded-lg bg-[#1c1c22] border border-[#2a2a33] px-3 py-2 text-sm text-[#f5f5f7]" />
            </div>
            <div>
              <label for="c-inst" class="block text-xs text-[#a1a1aa] mb-1">Instructor *</label>
              <input id="c-inst" name="instructor" type="text" required [(ngModel)]="formClase.instructor"
                class="w-full rounded-lg bg-[#1c1c22] border border-[#2a2a33] px-3 py-2 text-sm text-[#f5f5f7]" />
            </div>
            <div>
              <label for="c-dia" class="block text-xs text-[#a1a1aa] mb-1">Día *</label>
              <select id="c-dia" name="dia_semana" [(ngModel)]="formClase.dia_semana"
                class="w-full rounded-lg bg-[#1c1c22] border border-[#2a2a33] px-3 py-2 text-sm text-[#f5f5f7]">
                @for (d of dias; track d) {
                  <option [value]="d">{{ d }}</option>
                }
              </select>
            </div>
            <div>
              <label for="c-ini" class="block text-xs text-[#a1a1aa] mb-1">Hora Inicio *</label>
              <input id="c-ini" name="hora_inicio" type="time" required [(ngModel)]="formClase.hora_inicio"
                class="w-full rounded-lg bg-[#1c1c22] border border-[#2a2a33] px-3 py-2 text-sm text-[#f5f5f7]" />
            </div>
            <div>
              <label for="c-fin" class="block text-xs text-[#a1a1aa] mb-1">Hora Fin *</label>
              <input id="c-fin" name="hora_fin" type="time" required [(ngModel)]="formClase.hora_fin"
                class="w-full rounded-lg bg-[#1c1c22] border border-[#2a2a33] px-3 py-2 text-sm text-[#f5f5f7]" />
            </div>
            <div>
              <label for="c-cupo" class="block text-xs text-[#a1a1aa] mb-1">Cupo Máximo *</label>
              <input id="c-cupo" name="cupo_maximo" type="number" min="1" [(ngModel)]="formClase.cupo_maximo"
                class="w-full rounded-lg bg-[#1c1c22] border border-[#2a2a33] px-3 py-2 text-sm text-[#f5f5f7]" />
            </div>
            <div class="md:col-span-2 lg:col-span-3">
              <label for="c-desc" class="block text-xs text-[#a1a1aa] mb-1">Descripción</label>
              <input id="c-desc" name="descripcion" type="text" [(ngModel)]="formClase.descripcion"
                class="w-full rounded-lg bg-[#1c1c22] border border-[#2a2a33] px-3 py-2 text-sm text-[#f5f5f7]" />
            </div>
            <div class="md:col-span-2 lg:col-span-3 flex justify-end gap-2">
              <button type="button" (click)="mostrarForm.set(false)" class="btn-gym-secondary">Cancelar</button>
              <button type="submit" [disabled]="guardando()" class="btn-gym-primary">Guardar Clase</button>
            </div>
          </form>
        </section>
      }

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @for (c of clases(); track c.id) {
          <article class="gym-card p-5 flex flex-col justify-between border-l-4 border-l-[#ffd100]">
            <div>
              <div class="flex items-center justify-between gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#ffd100]/15 text-[#ffd100]">
                  {{ c.dia_semana }}
                </span>
                <span class="text-xs font-mono text-[#a1a1aa]">
                  {{ c.hora_inicio.slice(0, 5) }} – {{ c.hora_fin.slice(0, 5) }}
                </span>
              </div>
              <h2 class="text-lg font-extrabold text-[#f5f5f7] mt-3">{{ c.nombre }}</h2>
              <p class="text-xs text-[#a1a1aa] mt-1">Instructor: {{ c.instructor }} · Cupo: {{ c.cupo_maximo }}</p>
              <p class="text-sm text-[#d4d4d8] mt-2">{{ c.descripcion || 'Clase grupal del gimnasio.' }}</p>
            </div>
            @if (esStaff()) {
              <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-[#2a2a33]">
                <button type="button" (click)="abrirEditar(c)" class="btn-gym-secondary !py-1 !px-3 text-xs">Editar</button>
                <button type="button" (click)="eliminar(c)" class="btn-gym-secondary !py-1 !px-3 text-xs hover:!border-red-400 hover:text-red-300">Eliminar</button>
              </div>
            }
          </article>
        }
      </div>
    </section>
  `,
})
export class ClasesComponent implements OnInit {
  private readonly http = inject(HttpClient);
  private readonly srvAuth = inject(AuthService);

  public readonly esStaff = computed(() => {
    const rol = this.srvAuth.userActualS().rol_id as Roles;
    return rol === Roles.Admin || rol === Roles.Entrenador;
  });

  public readonly dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
  public readonly clases = signal<ClaseItem[]>([]);
  public readonly mostrarForm = signal(false);
  public readonly editandoId = signal<number | null>(null);
  public readonly guardando = signal(false);
  public readonly mensaje = signal('');
  public readonly error = signal('');

  public formClase = {
    nombre: '',
    descripcion: '',
    instructor: '',
    dia_semana: 'Lunes',
    hora_inicio: '07:00',
    hora_fin: '08:00',
    cupo_maximo: 18,
  };

  ngOnInit(): void {
    this.cargar();
  }

  public cargar(): void {
    this.http.get<{ data: ClaseItem[] }>(API_URL).subscribe({
      next: (res) => this.clases.set(res.data ?? []),
      error: () => this.error.set('No se pudieron cargar las clases.'),
    });
  }

  public abrirNueva(): void {
    this.editandoId.set(null);
    this.formClase = {
      nombre: '',
      descripcion: '',
      instructor: '',
      dia_semana: 'Lunes',
      hora_inicio: '07:00',
      hora_fin: '08:00',
      cupo_maximo: 18,
    };
    this.mostrarForm.set(true);
  }

  public abrirEditar(c: ClaseItem): void {
    this.editandoId.set(c.id);
    this.formClase = {
      nombre: c.nombre,
      descripcion: c.descripcion ?? '',
      instructor: c.instructor,
      dia_semana: c.dia_semana,
      hora_inicio: c.hora_inicio.slice(0, 5),
      hora_fin: c.hora_fin.slice(0, 5),
      cupo_maximo: c.cupo_maximo,
    };
    this.mostrarForm.set(true);
  }

  public guardar(): void {
    this.guardando.set(true);
    this.error.set('');
    this.mensaje.set('');

    const payload = {
      ...this.formClase,
      cupo_maximo: Number(this.formClase.cupo_maximo),
      hora_inicio:
        this.formClase.hora_inicio.length === 5
          ? `${this.formClase.hora_inicio}:00`
          : this.formClase.hora_inicio,
      hora_fin:
        this.formClase.hora_fin.length === 5
          ? `${this.formClase.hora_fin}:00`
          : this.formClase.hora_fin,
    };

    const id = this.editandoId();
    const obs = id === null ? this.http.post(API_URL, payload) : this.http.put(`${API_URL}/${id}`, payload);

    obs.subscribe({
      next: () => {
        this.guardando.set(false);
        this.mostrarForm.set(false);
        this.mensaje.set(id === null ? 'Clase creada.' : 'Clase actualizada.');
        this.cargar();
      },
      error: (err) => {
        this.guardando.set(false);
        this.error.set(err?.error?.error ?? 'No se pudo guardar la clase.');
      },
    });
  }

  public eliminar(c: ClaseItem): void {
    if (!confirm(`¿Eliminar la clase "${c.nombre}"?`)) {
      return;
    }
    this.http.delete(`${API_URL}/${c.id}`).subscribe({
      next: () => {
        this.mensaje.set('Clase eliminada.');
        this.cargar();
      },
      error: (err) => this.error.set(err?.error?.error ?? 'No se pudo eliminar la clase.'),
    });
  }
}