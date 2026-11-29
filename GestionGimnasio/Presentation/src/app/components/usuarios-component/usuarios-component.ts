import { HttpClient, HttpParams } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatIconModule } from '@angular/material/icon';

import { environment } from '../../../environments/environment';
import { RoleItem, UsuarioItem } from '../../shared/models/interfaces';

const API_URL = `${environment.servidor}/usuarios`;

@Component({
  selector: 'app-usuarios-component',
  imports: [FormsModule, MatIconModule],
  templateUrl: './usuarios-component.html',
  styleUrl: './usuarios-component.css',
})
export class UsuariosComponent implements OnInit {
  private readonly http = inject(HttpClient);

  public readonly usuarios = signal<UsuarioItem[]>([]);
  public readonly roles = signal<RoleItem[]>([]);
  public readonly total = signal(0);
  public readonly offset = signal(0);
  public readonly limit = signal(8);
  public readonly cargando = signal(false);
  public readonly guardando = signal(false);
  public readonly mostrarForm = signal(false);
  public readonly editandoId = signal<number | null>(null);
  public readonly mensaje = signal('');
  public readonly error = signal('');

  public filtroUsername = '';
  public filtroRol = '';

  public formUsuario = {
    username: '',
    password: '',
    rol_id: 2,
    activo: true,
  };

  public readonly paginaActual = computed(() => Math.floor(this.offset() / this.limit()) + 1);
  public readonly totalPaginas = computed(() =>
    Math.max(1, Math.ceil(this.total() / this.limit()))
  );

  ngOnInit(): void {
    this.http.get<{ data: RoleItem[] }>(`${API_URL}/roles`).subscribe({
      next: (r) => this.roles.set(r.data ?? []),
    });
    this.cargar();
  }

  public cargar(): void {
    this.cargando.set(true);
    this.error.set('');
    let params = new HttpParams();
    if (this.filtroUsername.trim()) {
      params = params.set('username', this.filtroUsername.trim());
    }
    if (this.filtroRol) {
      params = params.set('rol_id', this.filtroRol);
    }

    this.http
      .get<{ data: UsuarioItem[]; pagination: { total: number } }>(
        `${API_URL}/filter/${this.offset()}/${this.limit()}`,
        { params }
      )
      .subscribe({
        next: (res) => {
          this.usuarios.set(res.data ?? []);
          this.total.set(res.pagination?.total ?? 0);
          this.cargando.set(false);
        },
        error: () => {
          this.error.set('No se pudo cargar la lista de usuarios.');
          this.cargando.set(false);
        },
      });
  }

  public buscar(): void {
    this.offset.set(0);
    this.cargar();
  }

  public cambiarPagina(delta: number): void {
    const nuevoOffset = this.offset() + delta * this.limit();
    if (nuevoOffset < 0 || nuevoOffset >= this.total()) {
      return;
    }
    this.offset.set(nuevoOffset);
    this.cargar();
  }

  public abrirNuevo(): void {
    this.editandoId.set(null);
    this.formUsuario = { username: '', password: '', rol_id: 2, activo: true };
    this.mostrarForm.set(true);
  }

  public abrirEditar(u: UsuarioItem): void {
    this.editandoId.set(u.id);
    this.formUsuario = {
      username: u.username,
      password: '',
      rol_id: u.rol_id,
      activo: u.activo,
    };
    this.mostrarForm.set(true);
  }

  public guardar(): void {
    this.guardando.set(true);
    this.error.set('');
    this.mensaje.set('');

    const id = this.editandoId();
    const payload: Record<string, unknown> = {
      rol_id: Number(this.formUsuario.rol_id),
      activo: Boolean(this.formUsuario.activo),
    };

    if (id === null) {
      payload['username'] = this.formUsuario.username.trim().toLowerCase();
      payload['password'] = this.formUsuario.password;
    } else if (this.formUsuario.password.trim()) {
      payload['password'] = this.formUsuario.password;
    }

    const obs =
      id === null ? this.http.post(API_URL, payload) : this.http.put(`${API_URL}/${id}`, payload);

    obs.subscribe({
      next: () => {
        this.guardando.set(false);
        this.mostrarForm.set(false);
        this.mensaje.set(id === null ? 'Usuario creado correctamente.' : 'Usuario actualizado.');
        this.cargar();
      },
      error: (err) => {
        this.guardando.set(false);
        const errs = err?.error?.errors ? Object.values(err.error.errors).join(' ') : null;
        this.error.set(errs ?? err?.error?.error ?? 'No se pudo guardar el usuario.');
      },
    });
  }

  public eliminar(u: UsuarioItem): void {
    if (!confirm(`¿Eliminar el usuario "${u.username}"?`)) {
      return;
    }
    this.http.delete(`${API_URL}/${u.id}`).subscribe({
      next: () => {
        this.mensaje.set('Usuario eliminado.');
        this.cargar();
      },
      error: (err) => this.error.set(err?.error?.error ?? 'No se pudo eliminar el usuario.'),
    });
  }
}