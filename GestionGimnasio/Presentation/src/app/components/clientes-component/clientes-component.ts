import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { FormField, FormRoot, form, required } from '@angular/forms/signals';
import { MatIconModule } from '@angular/material/icon';

import { ClienteItem } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth.service';
import {
  ClienteCreatePayload,
  ClienteUpdatePayload,
  ClientesService,
} from '../../shared/services/clientes.service';

interface ClienteFormModel {
  cedula: string;
  nombre_completo: string;
  email: string;
  telefono: string;
  fecha_nacimiento: string;
  username: string;
  password: string;
  activo: boolean;
}

const EMPTY_FORM: ClienteFormModel = {
  cedula: '',
  nombre_completo: '',
  email: '',
  telefono: '',
  fecha_nacimiento: '',
  username: '',
  password: '',
  activo: true,
};

@Component({
  selector: 'app-clientes-component',
  imports: [FormsModule, FormRoot, FormField, MatIconModule],
  templateUrl: './clientes-component.html',
  styleUrl: './clientes-component.css',
})
export class ClientesComponent implements OnInit {
  private readonly srvClientes = inject(ClientesService);
  private readonly srvAuth = inject(AuthService);

  public readonly esAdmin = computed(
    () => (this.srvAuth.userActualS().rol_id as Roles) === Roles.Admin
  );

  public readonly clientes = signal<ClienteItem[]>([]);
  public readonly total = signal(0);
  public readonly offset = signal(0);
  public readonly limit = signal(8);
  public readonly cargando = signal(false);
  public readonly guardando = signal(false);
  public readonly mensaje = signal('');
  public readonly error = signal('');

  public filtroNombre = '';
  public filtroCedula = '';

  public readonly mostrarFormulario = signal(false);
  public readonly editandoId = signal<number | null>(null);
  public readonly modelo = signal<ClienteFormModel>({ ...EMPTY_FORM });

  public readonly frmCliente = form(
    this.modelo,
    (schema) => {
      required(schema.nombre_completo, { message: 'El nombre completo es obligatorio.' });
      required(schema.fecha_nacimiento, { message: 'La fecha de nacimiento es obligatoria.' });
    },
    {
      submission: {
        action: async () => {
          this.guardar();
        },
      },
    }
  );

  public readonly paginaActual = computed(() => Math.floor(this.offset() / this.limit()) + 1);
  public readonly totalPaginas = computed(() =>
    Math.max(1, Math.ceil(this.total() / this.limit()))
  );

  ngOnInit(): void {
    this.cargar();
  }

  public cargar(): void {
    this.cargando.set(true);
    this.error.set('');

    this.srvClientes
      .filter(this.offset(), this.limit(), {
        nombre: this.filtroNombre,
        cedula: this.filtroCedula,
      })
      .subscribe({
        next: (res) => {
          this.clientes.set(res.data ?? []);
          this.total.set(res.pagination?.total ?? 0);
          this.cargando.set(false);
        },
        error: () => {
          this.error.set('No se pudo cargar la lista de socios.');
          this.cargando.set(false);
        },
      });
  }

  public buscar(): void {
    this.offset.set(0);
    this.cargar();
  }

  public limpiarFiltros(): void {
    this.filtroNombre = '';
    this.filtroCedula = '';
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
    this.modelo.set({ ...EMPTY_FORM });
    this.error.set('');
    this.mensaje.set('');
    this.mostrarFormulario.set(true);
  }

  public abrirEditar(cliente: ClienteItem): void {
    this.editandoId.set(cliente.id);
    this.modelo.set({
      cedula: cliente.cedula,
      nombre_completo: cliente.nombre_completo,
      email: cliente.email ?? '',
      telefono: cliente.telefono ?? '',
      fecha_nacimiento: cliente.fecha_nacimiento,
      username: cliente.username ?? '',
      password: '',
      activo: cliente.activo,
    });
    this.error.set('');
    this.mensaje.set('');
    this.mostrarFormulario.set(true);
  }

  public cerrarFormulario(): void {
    this.mostrarFormulario.set(false);
    this.editandoId.set(null);
  }

  public guardar(): void {
    if (this.guardando()) {
      return;
    }

    const v = this.modelo();
    const id = this.editandoId();
    this.guardando.set(true);
    this.error.set('');
    this.mensaje.set('');

    if (id === null) {
      const payload: ClienteCreatePayload = {
        cedula: v.cedula.trim(),
        nombre_completo: v.nombre_completo.trim(),
        email: v.email.trim() || undefined,
        telefono: v.telefono.trim() || undefined,
        fecha_nacimiento: v.fecha_nacimiento,
        username: v.username.trim().toLowerCase(),
        password: v.password,
      };
      this.srvClientes.create(payload).subscribe({
        next: () => {
          this.guardando.set(false);
          this.mostrarFormulario.set(false);
          this.mensaje.set('Socio registrado correctamente.');
          this.cargar();
        },
        error: (err) => {
          this.guardando.set(false);
          this.error.set(this.extraerError(err));
        },
      });
    } else {
      const payload: ClienteUpdatePayload = {
        nombre_completo: v.nombre_completo.trim(),
        email: v.email.trim() || undefined,
        telefono: v.telefono.trim() || undefined,
        fecha_nacimiento: v.fecha_nacimiento,
        activo: v.activo,
      };
      this.srvClientes.update(id, payload).subscribe({
        next: () => {
          this.guardando.set(false);
          this.mostrarFormulario.set(false);
          this.mensaje.set('Datos del socio actualizados.');
          this.cargar();
        },
        error: (err) => {
          this.guardando.set(false);
          this.error.set(this.extraerError(err));
        },
      });
    }
  }

  public eliminar(cliente: ClienteItem): void {
    if (!confirm(`¿Deseas eliminar al socio "${cliente.nombre_completo}"?`)) {
      return;
    }
    this.error.set('');
    this.mensaje.set('');

    this.srvClientes.delete(cliente.id).subscribe({
      next: () => {
        this.mensaje.set('Socio eliminado correctamente.');
        this.cargar();
      },
      error: (err) => {
        this.error.set(this.extraerError(err));
      },
    });
  }

  private extraerError(err: { error?: { error?: string; errors?: Record<string, string> } }): string {
    if (err?.error?.errors) {
      return Object.values(err.error.errors).join(' ');
    }
    return err?.error?.error ?? 'Ocurrió un error al procesar la solicitud.';
  }
}