import { HttpClient } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import {
  IonBackButton,
  IonButton,
  IonButtons,
  IonContent,
  IonHeader,
  IonSpinner,
  IonTitle,
  IonToolbar,
} from '@ionic/angular';
import { API_URL } from '../config';

interface Clase {
  id: number;
  nombre: string;
  descripcion: string | null;
  instructor: string;
  dia_semana: string;
  hora_inicio: string;
  hora_fin: string;
  cupo_maximo: number;
  ocupados: number | string;
}

interface Reserva {
  id: number;
  clase_nombre: string;
  instructor: string;
  dia_semana: string;
  hora_inicio: string;
  hora_fin: string;
  fecha_clase: string;
  estado: string;
}

@Component({
  selector: 'app-clases',
  templateUrl: './clases.page.html',
  styleUrls: ['./clases.page.scss'],
  imports: [
    FormsModule,
    IonHeader,
    IonToolbar,
    IonTitle,
    IonContent,
    IonButtons,
    IonBackButton,
    IonButton,
    IonSpinner,
  ],
})
export class ClasesPage implements OnInit {
  private readonly http = inject(HttpClient);

  public readonly clases = signal<Clase[]>([]);
  public readonly reservas = signal<Reserva[]>([]);
  public readonly cargando = signal(true);
  public readonly mensaje = signal('');
  public readonly mensajeError = signal(false);

  public fechaClase = new Date().toLocaleDateString('en-CA'); // YYYY-MM-DD
  public readonly hoy = this.fechaClase;
  private clienteId = 0;

  ngOnInit(): void {
    this.http.get<{ data: { cliente_id: number } }>(`${API_URL}/clientes/mi-perfil`).subscribe({
      next: (r) => {
        this.clienteId = r.data.cliente_id;
        this.cargarTodo();
      },
      error: (e) => {
        this.cargando.set(false);
        this.mostrar(
          e.status === 404
            ? 'Este usuario no tiene perfil de cliente. Inicie sesión como Cliente.'
            : 'No se pudo cargar su perfil.',
          true
        );
      },
    });
  }

  public hora(h: string): string {
    return h?.slice(0, 5) ?? '';
  }

  public reservar(clase: Clase): void {
    this.http
      .post<{ message: string }>(`${API_URL}/clases/reservar`, {
        clase_id: clase.id,
        cliente_id: this.clienteId,
        fecha_clase: this.fechaClase,
      })
      .subscribe({
        next: (r) => {
          this.mostrar(r.message, false);
          this.cargarReservas();
          this.cargarClases();
        },
        error: (e) =>
          this.mostrar(e.error?.error ?? 'No se pudo realizar la reserva.', true),
      });
  }

  public cancelar(reserva: Reserva): void {
    this.http.patch(`${API_URL}/clases/reservas/${reserva.id}/cancelar`, {}).subscribe({
      next: () => {
        this.mostrar('Reserva cancelada.', false);
        this.cargarReservas();
        this.cargarClases();
      },
      error: () => this.mostrar('No se pudo cancelar la reserva.', true),
    });
  }

   private cargarTodo(): void {
    this.cargarClases();
    this.cargarReservas();
  }

  public cargarClases(): void {
    this.http
      .get<{ data: Clase[] }>(
        `${API_URL}/clases/filter/0/50?activa=true&fecha=${this.fechaClase}`
      )
      .subscribe({
        next: (r) => {
          this.clases.set(r.data);
          this.cargando.set(false);
        },
        error: () => {
          this.cargando.set(false);
          this.mostrar('No se pudieron cargar las clases.', true);
        },
      });
  }

  public cupos(c: Clase): number {
    return Math.max(c.cupo_maximo - Number(c.ocupados ?? 0), 0);
  }

  private cargarReservas(): void {
    this.http
      .get<{ data: Reserva[] }>(`${API_URL}/clases/reservas/cliente/${this.clienteId}`)
      .subscribe({ next: (r) => this.reservas.set(r.data) });
  }

  private mostrar(texto: string, esError: boolean): void {
    this.mensaje.set(texto);
    this.mensajeError.set(esError);
  }
}